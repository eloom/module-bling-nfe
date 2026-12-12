<?php
/**
* 
* Bling NFe para Magento 2
* 
* @category     elOOm
* @package      Modulo Bling NFe
* @copyright    Copyright (c) 2026 elOOm (https://eloom.tech)
* @version      1.0.0
* @license      https://opensource.org/licenses/OSL-3.0
* @license      https://opensource.org/licenses/AFL-3.0
*
*/
declare(strict_types=1);

namespace Eloom\BlingNfe\Factory;

use Eloom\BlingNfe\Api\PaymentInterface;
use Eloom\BlingNfe\Request\Payment\BoletoDataBuilder;
use Eloom\BlingNfe\Request\Payment\CreditCardDataBuilder;
use Eloom\BlingNfe\Request\Payment\PixDataBuilder;
use Magento\Sales\Model\Order\Payment\Interceptor;

class PaymentFactory {

  private const array PAYMENTS = [
    'eloom_payments_payu_boleto' => BoletoDataBuilder::class,
    'eloom_payments_payu_cc' => CreditCardDataBuilder::class,
    'eloom_payments_payu_cc_vault' => CreditCardDataBuilder::class,
    'eloom_payments_payu_pix' => PixDataBuilder::class,
    'eloom_payments_pagarme_boleto' => BoletoDataBuilder::class,
    'eloom_payments_pagarme_cc' => CreditCardDataBuilder::class,
    'eloom_payments_pagarme_pix' => PixDataBuilder::class,
  ];

  public function createPayment(Interceptor $payment): ?PaymentInterface {
    $key = $payment->getMethodInstance()->getCode();
    if (array_key_exists($key, self::PAYMENTS)) {
      $class = self::PAYMENTS[$key];
      return new $class($payment);
    }

    return null;
  }
}
