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

namespace Eloom\BlingNfe\Request\Payment;

use Eloom\BlingApi\Model\NotasFiscaisParcelaDTO;
use Eloom\BlingNfe\Api\PaymentInterface;
use Magento\Sales\Model\Order\Payment\Interceptor;

class CreditCardDataBuilder extends PaymentDataBuilder implements PaymentInterface {

  public function __construct(private Interceptor $payment) {
  }

  public function getInstallments(): array {
    $installments = [];
    $createTime = $this->payment->getOrder()->getUpdatedAt();

    $totalInstallments = $this->payment->getAdditionalInformation('installments');
    for ($i = 0; $i < $totalInstallments; $i++) {
      $days = ($i + 1) * 30;
      $paymentDay = $this->getPaymentDate($createTime, $days);

      $installments[$i] = (new NotasFiscaisParcelaDTO())
        ->setData($paymentDay)
        ->setValor($this->payment->getAdditionalInformation('installmentAmount'));
    }

    return $installments;
  }
}
