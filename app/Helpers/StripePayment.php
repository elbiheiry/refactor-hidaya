<?php

namespace App\Helpers;

use Modules\User\Entities\User;
use App\Models\BookingTransaction;

class StripePayment
{

    public $secret_key = '';

    function __construct()
    {
        $this->secret_key = config('app.stripe_secret');
        //        dd($this->secret_key);
        \Stripe\Stripe::setApiKey($this->secret_key);
    }

    /**
     * this function will return user's saved cards 
     * @param  user
     * @return cards array
     */
    public static function getSavedCards($user)
    {
        $cards = array();
        if (isset($user->id)) {
            if ($user->stripe_token != null) {
                $cards = \Stripe\Customer::retrieve($user->stripe_token)->sources->all()->data;
            }
        }
        return $cards;
    }

    /**
     * this function will create stripe customer and return customer object
     * @param  request object, user
     * @return customer object
     */
    public static function createCustomer($user)
    {
        $customer = \Stripe\Customer::create(array(
            "description" => "Customer Name : " . $user['first_name'] . " " . $user['last_name'],
            "email" => $user['email'],
            "address" => $user['address']
        ));
        return $customer;
    }

    /**
     * this function will complete the payment process and return the charge id
     * @param  subscription, request object, user
     * @return object
     */
    public static function makePayment($amount, $customer_key, $card_key, $booking_id)
    {
        try {
            $charge = array(
                "amount" => $amount,
                "currency" => "USD",
                "description" => "ok"
            );

            $charge['customer'] = $customer_key;
            $charge['card'] = $card_key;

            $charges = \Stripe\Charge::create($charge);

            $trans = new BookingTransaction();
            $trans->booking_id = $booking_id;
            $trans->transaction_id = $charges['id'];
            $trans->amount = $charges['amount'];
            $trans->status = $charges['status'];
            $trans->json_data = json_encode($charges);
            $trans->failure_message = $charges['failure_message'];
            $trans->save();

            return $charges;
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * this function will delete user's card
     * @param  card
     * @return card details
     */
    public static function deleteCard($card, $user)
    {
        if (isset($user->id)) {
            if ($user->stripe_token != null) {
                $cards = \Stripe\Customer::retrieve($user->stripe_token)->sources->retrieve($card);
                if (isset($cards->id)) {
                    $delete = '';
                    if ($delete = $cards->delete())
                        return $delete;
                    else
                        return "unable to delete card";
                } else
                    return "card not available";
            }
        }
    }

    /**
     * this function will add user's card
     * @param  card
     * @return card details
     */
    public static function addCard($token, $user, $cus = 0)
    {
        //        $user = Auth::user();
        if (isset($user->id)) {
            if ($user->stripe_token != null) {
                $customer = \Stripe\Customer::retrieve($user->stripe_token);
                if (isset($customer->id)) {
                    $card = '';
                    if ($card = $customer->sources->create(array("source" => $token)))
                        return $card;
                    else
                        return "unable to add card";
                } else
                    return "customer not available";
            } else {
                if ($cus == 0) {
                    $c = StripePayment::createCustomer('', $user);
                    if ($c) {
                        $user->stripe_token = $c->id;
                        $user->save();
                        $card = StripePayment::addCard($token, $user, 1);
                        return $card;
                    }
                }
            }
        }
    }
}
