<?php

namespace App\Services\Bills\Providers;

use App\Services\Bills\BillsProviderInterface;

class QuicktellerAdapter implements BillsProviderInterface
{

    //create a central curl call to topupbox api

    //write a function that uses Basic Auth to get token from quickteller
    private function get_quickteller_token()
    {
        $client_id = config('services.quickteller.client_id');
        $client_secret = config('services.quickteller.client_secret');
        $token_url = config('services.quickteller.token_url');

        $credentials = base64_encode($client_id . ':' . $client_secret);

        $headers = [
            'Authorization: Basic ' . $credentials,
            'Content-Type: application/x-www-form-urlencoded',
        ];

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $token_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_HTTPHEADER => $headers,
        ));

        $response = curl_exec($curl);
        curl_close($curl);
        $data = json_decode($response, true);
        return $data['access_token'] ?? null;
    }
   

    private function post_curl_call($endpoint, $payload = [], $method = 'POST', $base_url=null)
    {   
        $api_key = $this->get_quickteller_token();
        $base_url = $base_url ?? config('services.quickteller.base_url');
        $url = $base_url . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $api_key,
        ];

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => $headers,
        ));

        $response = curl_exec($curl);
        curl_close($curl);
        return json_decode($response, true);

    }


    private function post_curl_call2($endpoint, $payload = [], $method = 'POST', $base_url = null)
    {
        $api_key = config('services.topupbox.api_key');
        $base_url = $base_url ?? config('services.topupbox.base_url');
        $url = $base_url . $endpoint;

        $headers = [
            'Content-Type: application/json',
            'Authorization: ' . $api_key,
        ];

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => $headers,
        ));

        $response = curl_exec($curl);
        // dd($response);
        curl_close($curl);
        return json_decode($response, true);
    }

    private function get_curl_call($endpoint, $base_url=null)
    {
        $api_key = $this->get_quickteller_token();
        $base_url = $base_url ?? config('services.quickteller.base_url');
        $url = $base_url . $endpoint;
        // dd($url, $api_key);
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $api_key,
        ];

        $curl = curl_init();

        // dd($url, $api_key);
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => $headers,
        ));

        $response = curl_exec($curl);
        // dd($response);
        curl_close($curl);

        return json_decode($response, true);
    }


    
    public function get_data_plans(string $network): array
    {
        // dd($network);
        if($network == '9mobile'){
            $serviceid = 'etisalat';
        }elseif($network == 'mtn'){
            $serviceid = 4444;
        }elseif($network == 'glo'){
            $serviceid = 15944;
        }elseif($network == 'airtel'){
            $serviceid = 687;
        }elseif($network == 'dstv'){
            $serviceid = 17614;
        }
        $endpoint = "/services/options?serviceid={$serviceid}";
        $res = $this->get_curl_call($endpoint);
        if(!empty($res['PaymentItems'])){
            foreach($res['PaymentItems'] as $key => $item){
                if(isset($item['BillerId']) && $item['BillerId'] == $serviceid){
                    $data['data'][] = [
                        'id' => $item['Id'],
                        'name' => $item['Name'],
                        'amount' => $item['Amount'],
                        'network' => $network,
                        'serviceid' => $item['PaymentCode'],
                        'amount_type' => $item['AmountType'],
                        'code' => $item['Code'],
                        'biller_name' => $item['BillerName'],
                        'biller_id' => $item['BillerId'],
                        'biller_category_id' => $item['BillerCategoryId'],
                        'currency_code' => $item['CurrencyCode'],
                        'currency_symbol' => $item['CurrencySymbol'],
                        'item_currency_symbol' => $item['ItemCurrencySymbol'],
                        'children' => $item['Children'] ?? [],
                        'is_amount_fixed' => $item['IsAmountFixed'] ?? false,
                        'sort_order' => $item['SortOrder'] ?? 0,
                    ];
                }
            }
        }
        if(empty($data)){
            return [
                'status' => 'error',
                'message' => 'No data plans found for this network',
            ];
        }
        return $data;
    }


    public function requery(array $payload): array
    {
       
        $endpoint = "/services/api/v2/w1/query/{$payload['customer_reference']}";
        // dd($endpoint);
        return $this->get_curl_call($endpoint);

    }

    public function buy_airtime(array $payload): array
    {

        $payload['customer_reference'] = 'ref' . time();
        $network = $payload['network'];

        // Example mock response, replace with real Topupbox API call
        $endpoint = "/Transactions"; // Adjust endpoint as needed

        //mock it for test
        // if (config('app.env') === 'local') {
        //     return [
        //         "status" => "2000",
        //         "response" => "Success",
        //         "message" => "Success",
        //         "amount" => "100",
        //         "discountAmount" => "100.00",
        //         "balance" => "9600.00",
        //         "statusCode" => null,
        //         "customer_reference" => "rex001",
        //         "referenceNumber" => "2025092715530937910267937",
        //         "correlationId" => "c18a08ee-a140-497e-86ed-80d6476549c2",
        //         "messageFromNetwork" => "Success",
        //         "confirmationCode" => "2025092715530937910267937"
        //     ];
        // }


        $res = $this->post_curl_call($endpoint, $payload);
        if($res['ResponseCode'] == '90000' || $res['ResponseDescription'] == 'Success'){
            $res['status'] =  2000;
            $res['message'] = 'Data purchase successful';
        }else{
            $res['status'] =  4000;
            $res['message'] = 'Data purchase failed: ' . ($res['ResponseDescription'] ?? 'Unknown error');
        }
       
        return $res;

    }

    public function data(array $payload): array
    {

        $payload['customer_reference'] = 'ref' . time();
        $network = $payload['network'];


        // Example mock response, replace with real Topupbox API call
        $endpoint = "/Transactions"; // Adjust endpoint as needed

        //mock it for test
        // if (config('app.env') === 'local') {
        //     return [
        //         "status" => "2000",
        //         "response" => "Success",
        //         "message" => "Success",
        //         "amount" => "100",
        //         "discountAmount" => "100.00",
        //         "balance" => "9600.00",
        //         "statusCode" => null,
        //         "customer_reference" => "rex001",
        //         "referenceNumber" => "2025092715530937910267937",
        //         "correlationId" => "c18a08ee-a140-497e-86ed-80d6476549c2",
        //         "messageFromNetwork" => "Success",
        //         "confirmationCode" => "2025092715530937910267937"
        //     ];
        // }

        $res = $this->post_curl_call($endpoint, $payload);
        if($res['ResponseCode'] == '90000' || $res['ResponseDescription'] == 'Success'){
            $res['status'] =  2000;
            $res['message'] = 'Data purchase successful';
        }else{
            $res['status'] =  4000;
            $res['message'] = 'Data purchase failed: ' . ($res['ResponseDescription'] ?? 'Unknown error');
        }
       
        return $res;
    }




    public function data_plans(): array
    {
        // Shago data plans API call here
    }

    public function cable_plans(?string $provider = null): array
    {
        // Shago cable plans API call here
    }

    public function electricity_plans(): array
    {
        // Quickteller electricity plans API call here
        $endpoint = "/services?categoryId=1";
        $res = $this->get_curl_call($endpoint);
        if(isset($res['BillerList']) && $res['BillerList']['Category'][0]['Billers']){
            foreach($res['BillerList']['Category'][0]['Billers'] as $k=>$item){
                $data['data'][$k]['name'] = $item['Name'];
                $data['data'][$k]['shortName'] = $item['ShortName'];
                $data['data'][$k]['serviceType'] = null;
                $data['data'][$k]['billerId'] = $item['Id'];
                $data['data'][$k]['productId'] = $item['ProductCode'] ?? null;
                $data['data'][$k]['amountType'] = $item['AmountType'];
                $data['data'][$k]['payDirectCode'] = $item['PayDirectProductId'];
            }
        }
        
        return $data;
    }

    public function airtime(array $payload): array
    {
        // Example mock response, replace with real Shago API call
        return [
            'status'   => 'success',
            'provider' => 'shago',
            'message'  => 'Airtime purchase successful',
        ];
    }

  
    public function cable(array $payload): array
    {
        // Shago cable API call here
    }


    public function buy_electricity(array $payload): array
    {
        // === MOCK MODE ===
        // You can remove this section later when the real API is back online.
        if (config('app.env') !== 'production') {
            return [
                'status' => 'success',
                'message' => 'Electricity purchase successful (mocked response)',
                'data' => [
                    'transaction_reference' => 'TXN-' . uniqid(),
                    'meter_number' => $payload['meter_number'] ?? '12345678901',
                    'disco' => $payload['disco'] ?? 'IKEJA-ELECTRIC',
                    'amount' => $payload['amount'] ?? 5000,
                    'token' => str_pad(strval(mt_rand(0, 9999999999999999)), 16, '0', STR_PAD_LEFT),
                    'units' => round(($payload['amount'] ?? 5000) / 80, 2), // mock calculation
                    'customer_name' => $payload['customer_name'] ?? 'John Doe',
                    'customer_address' => '123 Example Street, Lagos',
                    'payment_method' => 'wallet',
                    'response_time' => now()->toDateTimeString(),
                ],
            ];
        }

        // === REAL API CALL ===
        $base_url = "https://sandbox.vasapi.topupbox.com";
        $endpoint = "/services/bills/electricity-request";

        try {
            return $this->post_curl_call($endpoint, $payload, 'POST', $base_url);
        } catch (\Exception $e) {
            // fallback if endpoint fails
            return [
                'status' => 'error',
                'message' => 'Failed to connect to electricity API: ' . $e->getMessage(),
            ];
        }
    }

    public function name_lookup(array $payload): array
    {
        $payload = [
            'customers'      => [
                [
                    'PaymentCode' => $payload['service_type'],
                    'CustomerId'  => $payload['account_number'],
                ],
            ],
            'TerminalId'     => '3PBL0001',
        ];

        $endpoint = "/Transactions/validatecustomers"; // Adjust endpoint as needed
        $res = $this->post_curl_call($endpoint, $payload, 'POST');
        if($res['ResponseCode']==90000){
            $res['status'] = 'Success';
            $res['data']['customerName']  = $res['Customers'][0]['ResponseDescription'];
        }else{
            $res['status'] = 'Failed';
        }
    
        return $res;
    }

    public function balance(): array
    {
        return ['status' => 'unsupported', 'message' => 'Quickteller does not expose a balance endpoint'];
    }

    public function customer_transactions(array $payload): array
    {
        return ['status' => 'unsupported', 'message' => 'Quickteller does not expose a customer transactions endpoint', 'data' => []];
    }
}
