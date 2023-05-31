<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Constants\Constants;
use App\Models\Collection;
use App\Models\Configuration;
use App\Models\Content;
use App\Models\AnonymousPurchase;
use App\Models\Userable;
use App\Models\Price;
use App\Services\Payment\Providers\ApplePay\ApplePay;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Services\Payment\Providers\Stripe\Stripe as StripePayment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Jobs\Payment\AnonymousPurchase as AnonymousPurchaseJob;
use Illuminate\Support\Str;
use App\Http\Resources\ContentResource;
use App\DTOs\Payments\Requests\MakeAnonymousPurchaseDTO;
use App\DTOs\Payments\Requests\LinkAnonymousPurchaseDTO;
use App\Interactors\Payments\LinkAnonymousPurchaseInteractor;

class AnonymousPurchaseController extends Controller
{
    /**
     * @OA\Post(
     *      path="payments/anonymous-purchases",
     *      operationId="makeAnonymousPurchase",
     *      tags={"Payments"},
     *      summary="Make Anonymous Purchase",
     *      description="Make Anonymous Purchase",
     *      @OA\Response(
     *          response=200,
     *          description="Anonymous attempted purchase was successful",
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

    public function makePurchase (Request $request)
    {
        $makePurchaseDTO = new MakeAnonymousPurchaseDTO($request->all());

        $total_amount_in_dollars = 0;
        foreach ($makePurchaseDTO->items as $item) {
            $price = Price::where('id', $item['price_id'])->first();
            if (is_null($price)) {
                // price does not exist so this purchase is probably nefarious and we should not add this item to the total purchase
                continue;
                }

            $number_of_tickets = 1;
            if (isset($item['number_of_tickets'])) {
                $number_of_tickets = $item['number_of_tickets'];
            }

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
                //item does not exist so should not be included in total sum and purchase may be nefarious
                continue;
            }
            $actual_price = $price->amount * $number_of_tickets;
            //add total price
            $total_amount_in_dollars = bcadd($total_amount_in_dollars, $actual_price, 2);
        }

            Log::info("Anonymous attempted purchase began");
            $payment_verified = false;
            $amount_in_dollars = 0;
            $fee = 0;
            $actual_flk_from_amount_paid = 0;
            $expected_flk_based_on_content_price = bcdiv($total_amount_in_dollars, 1.03, 2) * 100;
            $provider_id = '';
            $naira_to_dollar = Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first(); 

            switch ($makePurchaseDTO->provider) {
                case 'flutterwave':
                    $flutterwave = new Flutterwave;
                    $req = $flutterwave->verifyTransaction($makePurchaseDTO->provider_response['transaction_id']);
                    if (($req->status === 'success' && $req->data->status === 'successful')) {
                        $amount_in_dollars = bcdiv($req->data->amount, $naira_to_dollar->value, 2);
                        $actual_flk_from_amount_paid = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                        $fee = bcdiv($req->data->app_fee, $naira_to_dollar->value, 2);
                        $provider_id = $req->data->id;
                        $payment_verified = true;
                    }
                    break;
                case 'stripe':
                    $stripe = new StripePayment;
                    $amount_in_dollars = bcdiv($makePurchaseDTO->amount_in_cents, 100, 2);
                    $actual_flk_from_amount_paid = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                    $req = $stripe->chargeViaToken($makePurchaseDTO->amount_in_cents, $makePurchaseDTO->provider_response['id']);

                    if (($req->status === 'succeeded' && $req->paid === true)) {
                        $fee = bcdiv(bcadd(bcmul(0.029, $req->amount, 2), 30, 2), 100, 2); //2.9% + 30c convert to dollar
                        $amount_in_dollars = bcdiv($req->amount, 100, 2);
                        $actual_flk_from_amount_paid = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                        $provider_id = $req->id;
                        $payment_verified = true;
                    }
                    
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

            if (!$payment_verified) {
                return $this->respondBadRequest('Payment provider did not verify payment');
            }
            $min_variation = $expected_flk_based_on_content_price - bcmul($expected_flk_based_on_content_price, .03, 2);
            $max_variation = $expected_flk_based_on_content_price + bcmul($expected_flk_based_on_content_price, .03, 2);
            if ($actual_flk_from_amount_paid < $min_variation || $request->expected_flk_amount > $max_variation) {
                return $this->respondBadRequest("Flok Cowrie conversion is not correct. Expects +/-3% of {$expected_flk_based_on_content_price} based on total content(s) price [{$total_amount_in_dollars}] but got {$actual_flk_from_amount_paid} from amount paid [{$amount_in_dollars}]");
            }
            AnonymousPurchaseJob::dispatch([
                'total_amount' => $amount_in_dollars,
                'total_fees' => $fee,
                'payer_email' => $makePurchaseDTO->email,
                'payer_name' => $makePurchaseDTO->name,
                'provider' => $makePurchaseDTO->provider,
                'provider_id' => $provider_id,
                'items' => $makePurchaseDTO->items,
            ]);

            Log::info("Anonymous attempted purchase was successful");
            return $this->respondWithSuccess('Payment received successfully');
    }

    /**
     * @OA\Post(
     *      path="contents/anonymous-purchase-link",
     *      operationId="linkAnonymousPurchases",
     *      tags={"Payments"},
     *      summary="Link Anonymous Purchases",
     *      description="Link Anonymous Purchases",
     *      @OA\Response(
     *          response=200,
     *          description="Anonymous Purchase has been successfully linked",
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

    public function linkAnonymousPurchase(Request $request)
    {
        $linkAnonymousPurchaseDTO = new LinkAnonymousPurchaseDTO($request->all());
        LinkAnonymousPurchaseInteractor::execute($linkAnonymousPurchaseDTO);
        
        return $this->respondWithSuccess('Anonymous Purchase has been successfully linked');   
    }
}
