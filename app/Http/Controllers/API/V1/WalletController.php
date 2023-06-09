<?php

namespace App\Http\Controllers\API\V1;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Jobs\Payment\FundWallet as FundWalletJob;
use App\Jobs\Payment\Purchase as PurchaseJob;
use App\Models\Collection;
use App\Models\Content;
use App\Models\Price;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Payment\Providers\ApplePay\ApplePay;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Services\Payment\Providers\Stripe\Stripe as StripePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Configuration;
use App\DTOs\Payments\Requests\FundWalletDTO;
use App\DTOs\Payments\Requests\PayViaWalletDTO;
use App\DTOs\Payments\Queries\PayViaWalletQueryDTO;
use App\DTOs\Payments\Requests\WithdrawFromWalletDTO;
use App\DTOs\Payments\Queries\WithdrawFromWalletQueryDTO;
use App\Queries\Payments\WithdrawFromWalletQuery;
use App\Interactors\Payments\WithdrawFromWalletInteractor;
use App\Interactors\Payments\PayViaWalletInteractor;

class WalletController extends Controller
{
    /**
     * @OA\Patch(
     *      path="payments/easy-fund-wallet",
     *      operationId="fundWallet",
     *      tags={"Payments"},
     *      summary="fund a user wallet",
     *      description="funds a user wallet",
     *      @OA\Response(
     *          response=200,
     *          description="Payment received successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="payments",
     *                           ref="#/components/schemas/Payments"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function fundWallet(Request $request)
    {
        $fundWalletDTO = new FundWalletDTO($request->all());
        
        $user = User::where('email', $fundWalletDTO->username)->orWhere('username', $fundWalletDTO->username)->first();
        if (is_null($user)) {
            $user = $request->user();
        }

        if (is_null($user)) {
            return $this->respondBadRequest('Please provide a valid username, email, or authentication header');
        }

        Log::info("User attempted purchase began");
        Log::info($user);
        $payment_verified = false;
        $amount_in_dollars = 0;
        $fee = 0;
        $expected_flk_based_on_amount = 0;
        $provider_id = '';
        $naira_to_dollar = Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();

        switch ($request->provider) {
            case 'flutterwave':
                $flutterwave = new Flutterwave;
                $req = $flutterwave->verifyTransaction($request->provider_response['transaction_id']);
                if (($req->status === 'success' && $req->data->status === 'successful')) {
                    $amount_in_dollars = bcdiv($req->data->amount, $naira_to_dollar->value, 2);
                    $expected_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                    $fee = bcdiv($req->data->app_fee, $naira_to_dollar->value, 2);
                    $provider_id = $req->data->id;
                    $payment_verified = true;
                }
                break;
            case 'stripe':
                $stripe = new StripePayment;
                $amount_in_dollars = bcdiv($request->amount_in_cents, 100, 2);
                $expected_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                $req = $stripe->chargeViaToken($request->amount_in_cents, $request->provider_response['id']);

                if (($req->status === 'succeeded' && $req->paid === true)) {
                    $fee = bcdiv(bcadd(bcmul(0.029, $req->amount, 2), 30, 2), 100, 2); //2.9% + 30c convert to dollar
                    $amount_in_dollars = bcdiv($req->amount, 100, 2);
                    $expected_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                    $provider_id = $req->id;
                    $payment_verified = true;
                }
                
                break;
            case 'apple':
                $apple = new ApplePay;
                $product_id = $request->provider_response['product_id'];
                $req = $apple->verifyTransaction($request->provider_response['receipt_data']);
                if ($req->status === 0) {
                    if ($product_id !== $req->receipt->in_app[0]->product_id) {
                        Log::info($request);
                        Log::info("Product ID supplied [{$product_id}] is not same that was paid for [{$req->receipt->in_app[0]->product_id}].");
                    } else {
                        $amount_in_dollars = ApplePay::PRODUCT_TO_AMOUNT[$product_id];
                        $expected_flk_based_on_amount = ApplePay::PRODUCT_TO_FLC[$product_id];
                        $fee = bcdiv(bcmul(30, $amount_in_dollars, 2), 100, 2);
                        $provider_id = $req->receipt->in_app[0]->transaction_id;
                        $payment_verified = true;
                    } 
                }
                break;
            default:
                return $this->respondBadRequest('Invalid provider specified');
        }

        if (!$payment_verified) {
            return $this->respondBadRequest('Payment provider did not verify payment');
        }
        /**
         * Removing this line because frontend and backend are now synced in conversion rates and the center of control for conversion is now on the backend
         * $min_variation = $expected_flk_based_on_amount - bcmul($expected_flk_based_on_amount, .03, 2);
         * $max_variation = $expected_flk_based_on_amount + bcmul($expected_flk_based_on_amount, 0.03, 2);
         */
        /*if ($request->expected_flk_amount < $min_variation || $request->expected_flk_amount > $max_variation) {
            return $this->respondBadRequest("Flok Cowrie conversion is not correct. Expects +/-3% of {$expected_flk_based_on_amount} for \${$amount_in_dollars} but got {$request->expected_flk_amount}");
        }*/
        FundWalletJob::dispatch([
            'user' => $user,
            'wallet' => $user->wallet()->first(),
            'provider' => $fundWalletDTO->provider,
            'provider_id' => $provider_id,
            'amount' => $amount_in_dollars,
            'flk' => $fundWalletDTO->expected_flk_amount,
            'fee' => $fee,
            'fund_type' => $fundWalletDTO->fund_type,
            'funder_name' => $fundWalletDTO->funder_name,
            'fund_note' => $fundWalletDTO->fund_note,
            'originating_currency' => $fundWalletDTO->originating_currency,
            'originating_content_id' => $fundWalletDTO->originating_content_id,
            'originating_client_source' => $fundWalletDTO->originating_client_source,
        ]);
            
        Log::info("User attempted purchase was successful");
        return $this->respondWithSuccess('Payment received successfully');
    }

    /**
     * @OA\Patch(
     *      path="account/withdraw-from-wallet",
     *      operationId="withdrawFromWallet",
     *      tags={"Account"},
     *      summary="withdraw from wallet",
     *      description="withdraws from a user wallet",
     *      @OA\Response(
     *          response=200,
     *          description="Withdrawal successful. You should receive your money soon.",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="account",
     *                           ref="#/components/schemas/Account"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function withdrawFromWallet(Request $request)
    {
        $withdrawFromWalletDTO = new WithdrawFromWalletDTO([
            'amount_in_flk' => $request->amount_in_flk,
            'user_id' => $request->user()->id,
        ]);

        $user = WithdrawFromWalletQuery::execute($withdrawFromWalletDTO);

        if ( is_null($user)) {
            return $this->respondBadRequest('You need to have a published content before you can withdraw from your wallet');
        }

        if($user->kyc_verified == 0) {
            return $this->respondBadRequest('You need to verify your kyc before you can withdraw');
        }

        $payment_account = $request->user()->paymentAccounts()->first();
        if (is_null($payment_account)) {
            return $this->respondBadRequest('You need to add a payment account before you can withdraw from your wallet');
        }

        $wallet_balance = (float) $request->user()->wallet->balance;
        $total_amount_in_flk = $withdrawFromWalletDTO->amount_in_flk;

        if ((float) $total_amount_in_flk > $wallet_balance) {
            return $this->respondBadRequest('Your wallet balance is too low to make this withdrawal');
        }
            
        $user_payout = $request->user()->payouts()->where('generated_from', 'wallet')->orderBy('created_at', 'DESC')
        ->first();
        if ( ! is_null($user_payout)) {
            $last_payout = $user_payout->created_at;
            if ( $last_payout >= now()->subHours(24)) {
                $next_payout = $last_payout->addHours(24);
                return $this->respondBadRequest('You are only allowed to withdraw once within 24 hrs, your next withdrawal window will begin on '.$next_payout->toDayDateTimeString());
            }
        }

        $withdrawFromWalletQueryDTO = new WithdrawFromWalletQueryDTO([
            'user' => $request->user(),
            'total_amount_in_flk' => $total_amount_in_flk,
        ]);

        WithdrawFromWalletInteractor::execute($withdrawFromWalletQueryDTO);   

        return $this->respondAccepted('Withdrawal successful. You should receive your money soon.');
    }

    /**
     * @OA\Post(
     *      path="account/wallet-pay",
     *      operationId="PayViaWallet",
     *      tags={"Account"},
     *      summary="Pay Via wallet",
     *      description="Pay via wallet",
     *      @OA\Response(
     *          response=200,
     *          description="Items queued to be added to user's library.",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="account",
     *                           ref="#/components/schemas/Account"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function payViaWallet(Request $request)
    {
        $payViaWalletDTO = new PayViaWalletDTO($request->all());

        $total_amount_in_dollars = 0;
        foreach ($payViaWalletDTO->items as $item) {
            $price = Price::where('id', $item['price']['id'])->first();
            //validate that the content or collection exists
            $itemModel = null;
            switch ($item['type']) {
                case 'content':
                    $itemModel = Content::where('id', $item['id'])->first();
                    break;
                case 'collection':
                    $itemModel = Collection::where('id', $item['id'])->first();
                    break;
            }
            if (is_null($itemModel)) {
                return $this->respondBadRequest('You selected an item that does not exist.');
            }
            if ($itemModel->type == 'digiverse') {
                $subscriptions = $itemModel->subscriptions()->count();
                $max_subscribers = $itemModel->max_subscribers;
                if ( (! is_null($max_subscribers) && $subscriptions >= $max_subscribers)) {
                    return $this->respondBadRequest("Purchase limit has been reached for the item: '{$itemModel->title}'");
                }
            }
            //add total price
            $total_amount_in_dollars = bcadd($total_amount_in_dollars, $price->amount, 2);
        }

        $total_amount_in_dollars = (float) $total_amount_in_dollars;//convert from creator dollars to flk
        $total_amount_in_flk = (float) bcmul($total_amount_in_dollars, 100, 2);
        $wallet_balance = (float) $request->user()->wallet->balance;

        if ($total_amount_in_flk > $wallet_balance) {
            return $this->respondBadRequest('Your wallet balance is too low to make this purchase. Please fund your wallet with Flok Cowries and try again.');
        }

        $payViaWalletQueryDTO = new PayViaWalletQueryDTO([
            'user' => $request->user(),
            'total_amount_in_flk' => $total_amount_in_flk,
            'total_amount_in_dollars' => $total_amount_in_dollars,
            'items' => $payViaWalletDTO->items,
        ]);

        PayViaWalletInteractor::execute($payViaWalletQueryDTO);  

        return $this->respondAccepted("Items queued to be added to user's library.");
    }

    /**
     * @OA\Get(
     *      path="account/wallet-transactions",
     *      operationId="Get Wallet Transactions",
     *      tags={"Account"},
     *      summary="Get wallet transactions",
     *      description="Get Wallet Transactions",
     *      @OA\Response(
     *          response=200,
     *          description="Transactions retrieved successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="account",
     *                           ref="#/components/schemas/Account"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function getTransactions(Request $request)
    {
        $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
        $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;
        if ($limit > Constants::MAX_ITEMS_LIMIT) {
            $limit = Constants::MAX_ITEMS_LIMIT;
        }

        $transactions = $request->user()->wallet->transactions()->orderBy('created_at', 'desc')->paginate($limit, ['*'], 'page', $page);

        return $this->respondWithSuccess('Transactions retrieved successfully', [
            'transactions' => $transactions,
        ]);
    }
}
