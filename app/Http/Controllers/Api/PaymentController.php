<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;
use App\Models\Payment;
use Illuminate\Support\Str;

class PaymentController extends Controller
{

    public function create(Request $request)
    {

        try {

            $request->validate([
                'email' => 'required|email',
                'amount' => 'required|numeric',
                'method' => 'required'
            ]);

            MercadoPagoConfig::setAccessToken(env('MP_ACCESS_TOKEN'));

            $externalId = Str::uuid();

            $paymentLocal = Payment::create([
                'external_id' => $externalId,
                'amount' => $request->amount,
                'email' => $request->email,
                'payment_method' => $request->method
            ]);

            $client = new PaymentClient();

            $paymentData = [

                "transaction_amount" => (float)$request->amount,

                "description" => "Pagamento sistema",

                "external_reference" => $externalId,

                "payment_method_id" => $request->method,

                "payer" => [
                    "email" => $request->email
                ],

                "notification_url" => url('/api/payment/webhook')

            ];

            $payment = $client->create($paymentData);

            $update = [

                'mp_payment_id' => $payment->id,
                'status' => $payment->status
            ];

            // PIX
            if($request->method == "pix"){

                $update['pix_qr_code'] =
                $payment->point_of_interaction->transaction_data->qr_code;

                $update['pix_qr_base64'] =
                $payment->point_of_interaction->transaction_data->qr_code_base64;

            }

            // BOLETO
            if($request->method == "bolbradesco"){

                $update['boleto_url'] =
                $payment->transaction_details->external_resource_url;

            }

            $paymentLocal->update($update);

            return response()->json($paymentLocal);

        } catch(\Exception $e){

            return response()->json([
                "error"=>true,
                "message"=>$e->getMessage()
            ],500);

        }

    }