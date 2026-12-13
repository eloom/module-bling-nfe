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

namespace Eloom\BlingNfe\Normalizer;

use Eloom\BlingNfe\Api\Data\AttributeInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\LocalizedException;

class ProductNormalizer {

  /**
   * @return array{ncm: string, unit: string, type: string, source: int}
   * @throws LocalizedException
   */
  public function normalize(Product $product): array {
    $ncm = (string)$product->getNfeNcm();
    $unitAttribute = (string)$product->getAttributeText(AttributeInterface::NFE_UM);
    $typeAttribute = (string)$product->getAttributeText(AttributeInterface::NFE_ITEM_TYPE);
    $sourceAttribute = (string)$product->getAttributeText(AttributeInterface::NFE_PRODUCT_SOURCE);

    if ($ncm === '' || !preg_match('/\|\s*([A-Z]{2})\s*$/', $unitAttribute, $unitMatch) ||
      !preg_match('/\|\s*([PS])\s*$/', $typeAttribute, $typeMatch) ||
      !preg_match('/^\s*([0-8])(?:\s|-|$)/', $sourceAttribute, $sourceMatch)) {
      throw new LocalizedException(__('Product %1 has incomplete NF-e fiscal attributes.', $product->getSku()));
    }

    return [
      'ncm' => $ncm,
      'unit' => $unitMatch[1],
      'type' => $typeMatch[1],
      'source' => (int)$sourceMatch[1]
    ];
  }
}
