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

class PaymentDataBuilder {

  public function getPaymentDate($createTime, int $days): string {
    return (new \DateTime())->setTimestamp(strtotime($createTime . " + $days day"))->format('d/m/Y');
  }
}
