<?php

namespace App\Http\Controllers\API\V1;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Jobs\Payment\Flutterwave\Purchase as FlutterwavePurchaseHandler;
use App\Jobs\Payment\FundWallet as FundWalletJob;
use App\Jobs\Payment\Paystack\Purchase as PaystackPurchaseHandler;
use App\Jobs\Payment\Purchase as PurchaseJob;
use App\Jobs\Payment\Stripe\Purchase as StripePurchaseHandler;
use App\Models\Collection;
use App\Models\Configuration;
use App\Models\Content;
use App\Models\User;
use App\Services\Payment\Providers\ApplePay\ApplePay;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Services\Payment\Providers\Stripe\Stripe as StripePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Http\Resources\ConfigurationResource;   
use App\Jobs\Payment\AnonymousPurchase as AnonymousPurchaseJob;
use App\DTOs\Payments\Requests\ValidateBankDetailsViaFlutterwaveDTO;
use App\DTOs\Payments\Requests\FreeItemsDTO;

class PaymentController extends Controller
{
    /**
     * @OA\Get(
     *      path="payments/flutterwave/banks",
     *      operationId="getFlutterwaveBanks",
     *      tags={"Payments"},
     *      summary="Get Flutterwave banks",
     *      description="Get Flutterwave banks",
     *      @OA\Response(
     *          response=200,
     *          description="Banks received successfully",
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
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function getFlutterwaveBanks(Request $request)
    {

        $country_code = $request->query('country_code', 'NG');
        $allowed_country_codes = ['ng', 'gh', 'ug', 'tz'];
        if (! in_array(strtolower($country_code), $allowed_country_codes)) {
            return $this->respondBadRequest('Country is not supported for Flutterwave Payouts');
        }
        $flutterwave = new Flutterwave;
        $resp = $flutterwave->getBanks($country_code);
        return $this->respondWithSuccess('Banks retrieved successfully', [
            'banks' => $resp->data,
        ]);
    }

        /**
     * @OA\Get(
     *      path="payments/flutterwave/banks/branches",
     *      operationId="getFlutterwaveBankBranches",
     *      tags={"Payments"},
     *      summary="Get Flutterwave banks branches",
     *      description="Get Flutterwave bank branches",
     *      @OA\Response(
     *          response=200,
     *          description="Bank branches received successfully",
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
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    public function getFlutterwaveBankBranches(Request $request)
    {
        $id = $request->query('id');
        $flutterwave = new Flutterwave;
        $resp = $flutterwave->getBankBranch($id);
        if (isset($resp->status) && $resp->status === 'success') {
            return $this->respondWithSuccess('Bank branches retrieved successfully', [
                'branches' => $resp->data,
            ]);
        } else {
            return $this->respondBadRequest('An invalid bank code was supplied');
        }
    }

    /**
     * @OA\Post(
     *      path="payments/flutterwave/validate-bank-details",
     *      operationId="validateBankDetailsViaFlutterwaveBanks",
     *      tags={"Payments"},
     *      summary="Validate Bank Details Via Flutterwave",
     *      description="Validate Bank Details Via Flutterwave",
     *      @OA\Response(
     *          response=200,
     *          description="Account details resolved successfully",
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
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function validateBankDetailsViaFlutterwave(Request $request)
    {
        $validateBankDetailsDTO = new ValidateBankDetailsViaFlutterwaveDTO($request->all());

        $flutterwave = new Flutterwave;
        $resp = $flutterwave->validateAccountNumber($validateBankDetailsDTO->account_number, $validateBankDetailsDTO->bank_code);
        if (isset($resp->status) && $resp->status === 'success') {
            return $this->respondWithSuccess('Account details resolved successfully', $resp->data);
        } else {
            return $this->respondBadRequest('Unable to resolve bank details');
        }
    }

    /**
     * @OA\Post(
     *      path="payments/flutterwave/webhook",
     *      operationId="flutterwaveWebhook",
     *      tags={"Payments"},
     *      summary="Flutterwave Webhook",
     *      description="Flutterwave Webhook",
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
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function flutterwaveWebhook(Request $request)
    {
        $webhook_secret = config('app.env') == 'testing' ? 'testing_secret' :config('payment.providers.flutterwave.webhook_secret') ;

        $signature = $request->header('verif-hash');

        if (!$signature || ($signature !== $webhook_secret)) {
            Log::info("Invalid webhook attempted, wrong secret");
            Log::info($request);
            return $this->respondWithSuccess('Payment received successfully');
        }

        $flutterwave = new Flutterwave;
        $req = $flutterwave->verifyTransaction($request->data['id']);
        if ($req->status !== 'success' || $req->data->status !== 'successful') {
            Log::info("Invalid webhook attempted, invalid transaction or unsuccessful transaction");
            Log::info($request);

            return $this->respondWithSuccess('Payment received successfully');
        }

        $naira_to_dollar = Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();
        switch ($request->event) {
            case 'charge.completed':
                
                if (property_exists($req->data, 'meta') && 
                    is_object($req->data->meta) && 
                    property_exists($req->data->meta, 'payment_for') &&
                    $req->data->meta->payment_for === 'cowry_purchase'
                ) {
                    $meta = $req->data->meta;
                    $username = property_exists($meta, 'username') ? $meta->username : '';
                    $fund_type = property_exists($meta, 'fund_type') ? $meta->fund_type : '';
                    $funder_name = property_exists($meta, 'funder_name') ? $meta->funder_name : '';
                    $fund_note = property_exists($meta, 'fund_note') ? $meta->fund_note : '';

                    $amount_in_dollars = bcdiv($req->data->amount, $naira_to_dollar->value, 2);
                    $expected_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;

                    $user = User::where('email', $username)->orWhere('username', $username)->first();
                    if ($user) {
                        FundWalletJob::dispatch([
                            'user' => $user,
                            'wallet' => $user->wallet()->first(),
                            'provider' => 'flutterwave',
                            'provider_id' => $req->data->id,
                            'amount' => $amount_in_dollars,
                            'flk' => $expected_flk_based_on_amount,
                            'fee' => bcdiv($req->data->app_fee, $naira_to_dollar->value, 2),
                            'fund_type' => $fund_type,
                            'funder_name' => $funder_name,
                            'fund_note' => $fund_note,
                        ]);
                    }
                } else if (property_exists($req->data, 'meta') && 
                is_object($req->data->meta) && 
                property_exists($req->data->meta, 'payment_for') &&
                $req->data->meta->payment_for === 'anonymous_content_purchase') {
                    $meta = $req->data->meta;

                    $amount_in_dollars = bcdiv($req->data->amount, $naira_to_dollar->value, 2);
                    $expected_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;

                    $email = property_exists($meta, 'email') ? $meta->email : '';
                    $name = property_exists($meta, 'name') ? $meta->name : '';
                    $items = property_exists($meta, 'items') ? json_decode($meta->items, true) : [];
                    AnonymousPurchaseJob::dispatch([
                        'total_amount' => $amount_in_dollars,
                        'total_fees' => bcdiv($req->data->app_fee, $naira_to_dollar->value, 2),
                        'payer_email' => $email,
                        'payer_name' => $name,
                        'provider' => 'flutterwave',
                        'provider_id' => $req->data->id,
                        'items' => $items,
                    ]);
                }
                break;
        }
        
        return $this->respondWithSuccess('Payment received successfully');
    }

     /**
     * @OA\Post(
     *      path="payments/stripe/webhook",
     *      operationId="stripeWebhook",
     *      tags={"Payments"},
     *      summary="stripe Webhook",
     *      description="stripe Webhook",
     *      @OA\Response(
     *          response=200,
     *          description="",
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
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function stripeWebhook(Request $request)
    {
        Log::info($request->data);
    }

    public function processPaymentForProviders(Request $request)
    {
        try {
            $validator = Validator::make($request->input(), [
                'provider' => ['required', 'string', 'in:flutterwave,paystack,stripe'],
                'provider_response' => ['required'],
                'user' => ['required'],
                'user.public_id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
                'items' => ['required'],
                'items.*.public_id' => ['required', 'string' ],
                'items.*.type' => ['required', 'string', 'in:collection,content'],
                'items.*.price' => ['required'],
                'items.*.price.amount' => ['required', 'numeric'],
                'items.*.price.public_id' => ['required', 'string'],
                'items.*.price.interval' => ['required', 'string', 'in:year,month,week,day,one-off'],
                'items.*.price.interval_amount' => ['required', 'numeric'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            switch ($request->provider) {
                case 'paystack':
                    PaystackPurchaseHandler::dispatch([
                        'provider_response' => $request->provider_response,
                        'user' => $request->user,
                        'items' => $request->items,
                    ]);
                    break;
                case 'flutterwave':
                    FlutterwavePurchaseHandler::dispatch([
                        'provider_response' => $request->provider_response,
                        'user' => $request->user,
                        'items' => $request->items,
                    ]);
                    break;
                case 'stripe':
                    StripePurchaseHandler::dispatch([
                        'provider_response' => $request->provider_response,
                        'dollar_amount' => $request->stripe_dollar_amount,//is in cents
                        'user' => $request->user,
                        'items' => $request->items,
                    ]);
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }
            return $this->respondWithSuccess('Payment received successfully');
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

        /**
     * @OA\Post(
     *      path="payments/apple-pay/webhook",
     *      operationId="apple-payWebhook",
     *      tags={"Payments"},
     *      summary="apple-pay Webhook",
     *      description="apple-pay Webhook",
     *      @OA\Response(
     *          response=200,
     *          description="",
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
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

     public function applePayWebhook(Request $request)
     {
         Log::info($request->data);
     }
 
     /**
      * @OA\Get(
      *      path="payments/free",
      *      operationId="free items",
      *      tags={"Payments"},
      *      summary="Free Items",
      *      description="Free Items",
      *      @OA\Response(
      *          response=200,
      *          description="Item queued to be added to user's library.",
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
      *                           ref="#/components/schemas/Payment"
      *                         ),
      *                     ),
      *                  )
      *              )
      *          }
      *       )
      *     )
      */

    public function freeItems(Request $request)
    {
        $freeItemsDTO = new FreeItemsDTO($request->all());

        //check that Item is actually free. That means it's collection will also be free if it is a content
        $itemsThatCanBeAddedForFree = [];
        foreach ($freeItemsDTO->items as $item) {
            if ($item['type'] == 'content') {
                $itemModel = Content::where('id', $item['id'])->first();
                if (! is_null($itemModel)) {
                    $digivierse = $itemModel->collections()->first();
                    $digiversePrice = $digivierse->prices()->first();
                    $itemPrice = $itemModel->prices()->where('id', $item['price']['id'])->first();
                    if (! is_null($itemPrice) && ! is_null($digiversePrice) && $digiversePrice->amount === 0 && $itemPrice->amount === 0) {
                        $itemsThatCanBeAddedForFree[] = $item;
                    }
                }
            } else {
                $itemModel = Collection::where('id', $item['id'])->first();
                $itemPrice = $itemModel->prices()->first();
                $itemPrice = $itemModel->prices()->where('id', $item['price']['id'])->first();
                if (! is_null($itemPrice) && $itemPrice->amount == 0) {
                    $itemsThatCanBeAddedForFree[] = $item;
                }
            }
        }

        PurchaseJob::dispatch([
            'total_amount' => 0,
            'total_fees' => 0,
            'user' => $request->user()->toArray(),
            'provider' => 'local',
            'provider_id' => 'FREE-' . Str::random(6),
            'items' => $itemsThatCanBeAddedForFree,
        ]);

        return $this->respondAccepted("Item queued to be added to user's library.");
    }

     /**
     * @OA\Get(
     *      path="payments/exchange-rates",
     *      operationId="listExchangeRates",
     *      tags={"Payments"},
     *      summary="List Exchange Rates",
     *      description="List Exchange Rates",
     *      @OA\Response(
     *          response=200,
     *          description="Exchange rates retrieved successfully",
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
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function listExchangeRates()
    {
        $exchangeRates = Configuration::where('type', 'exchange_rate')->get();

        return $this->respondWithSuccess('Exchange rates retrieved successfully', [
            'exchangeRates' => new ConfigurationResource($exchangeRates),
        ]);
    }
}
