<?php

namespace Modules\Subscription\Services;

class DigiMatrix
{
    public function __construct() {}

    public function authLogin()
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/auth-login',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                'email' => config('digimatrix.email'),
                'password' => config('digimatrix.password')
            )),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded',
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Extract the access_token
        if (isset($responseData['data']['access_token'])) {
            $accessToken = $responseData['data']['access_token'];
            return $accessToken;
        } else {
            return false;
        }
    }

    public function protectedScript()
    {
        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/protected-script?targeted_element=%23cta_button',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            )
        ));

        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData['success'])) {
            return $responseData['success'];
        } else {
            return 'Transaction identifier not found';
        }
    }

    public function login($request)
    {
        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/login',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request->phone,
                "transaction_identify" => $request->transaction_identify,
                "device_type" => $request->platform,
                "uuid" => $request->uuid
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded',
            )
        ));

        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            return curl_error($curl);
            // echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return $responseData;
        }
    }

    public function loginConfirm($request)
    {
        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/login-confirm',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request->phone,
                "otp" => $request->otp,
                "device_type" => $request->platform,
                "uuid" => $request->uuid
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded'
            )
        ));


        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'Transaction identifier not found';
        }
    }

    public function subscriberDetails($request)
    {
        $token = $this->authLogin();
        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/subscriber-details?msisdn=' . $request->phone,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET'
        ));

        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ]);

        // Execute the request and capture the response
        $response = curl_exec($curl);
        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'Error';
        }
    }

    public function unsubscribe($request)
    {

        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/unsubscribe',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request->phone
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded'
            )
        ));


        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'Transaction identifier not found';
        }
    }

    public function subscriptionActivation($request)
    {

        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/subscription-activation',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request->phone
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded'
            )
        ));


        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'Transaction identifier not found';
        }
    }

    public function subscriptionActivationConfirm($request)
    {

        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/subscription-activation-confirm',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request->phone,
                "otp" => $request->otp,
                "device_type" => $request->platform
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded'
            )
        ));


        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'Transaction identifier not found';
        }
    }

    public function unsubscribeConfirm($request)
    {
        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/unsubscribe-confirm',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request->phone,
                "otp" => $request->otp,
                "device_type" => $request->platform
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded'
            )
        ));


        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'Transaction identifier not found';
        }
    }

    public function upgrade($request)
    {
        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/upgrade?msisdn=' . $request->phone . '&uuid=' . $request->uuid,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded',
            )
        ));

        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'Error';
        }
    }

    public function upgradeConfirm($request)
    {
        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/upgrade-confirm',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request->phone,
                "uuid" => $request->uuid,
                "otp" => $request->otp,
                "device_type" => $request->platform ?? 'web'
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded',
            )
        ));

        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'Error';
        }
    }

    public function sendSMS($request)
    {
        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/send-sms-template',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request['phone'],
                "type" => $request['type'],
                "user_name" => $request['phone'],
                "password" => $request['password']
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded',
            )
        ));

        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'error';
        }
    }

    public function sendSMSLink($request)
    {
        $token = $this->authLogin();

        // Initialize cURL session
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => config('digimatrix.api_url') . '/send-sms-template',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                "msisdn" => $request['phone'],
                "type" => $request['type'],
                "url" => $request['url']
            )),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/x-www-form-urlencoded',
            )
        ));

        // Execute the request and capture the response
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            echo 'Error:' . curl_error($curl);
        }

        // Close the cURL session
        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Return the transaction identifier if it exists
        if (isset($responseData)) {
            return $responseData;
        } else {
            return 'error';
        }
    }
}
