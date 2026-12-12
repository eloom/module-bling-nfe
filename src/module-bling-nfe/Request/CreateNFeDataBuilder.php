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

namespace Eloom\BlingNfe\Request;

use Eloom\Bling\Formatter\CustomerNormalizer;
use Eloom\BlingApi\Model\NfcePostRequest;
use Eloom\BlingApi\Model\NotasFiscaisContatoDTO;
use Eloom\BlingApi\Model\NotasFiscaisContatoEnderecoDTO;
use Eloom\BlingApi\Model\NotasFiscaisItemDTO;
use Eloom\BlingApi\Model\NotasFiscaisNaturezaOperacaoDTO;
use Eloom\BlingApi\Model\NotasFiscaisTransporteEtiquetaDTO;
use Eloom\BlingApi\Model\NotasFiscaisTransportePostDTO;
use Eloom\BlingApi\Model\NotasFiscaisTransporteTransportadorPostDTO;
use Eloom\BlingApi\Model\NotasFiscaisTransporteVolumePostDTO;
use Eloom\BlingNfe\Helper\Data as Helper;
use Eloom\BlingNfe\Normalizer\ProductNormalizer;
use Magento\Catalog\Model\ProductRepository;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\OrderInterface;

class CreateNFeDataBuilder {

  private const string NI = 'NI';

  public function __construct(private Helper             $helper,
                              private ProductRepository  $productRepository,
                              private CustomerNormalizer $customerNormalizer,
                              private ProductNormalizer  $productNormalizer) {
  }

  public function build(OrderInterface $order): NfcePostRequest {
    $storeId = $order->getStoreId();
    if (!$this->helper->isAllowedToGenerateNfeAR($order->getStatus(), $storeId)) {
      throw new LocalizedException(__('Order %1 - Status not allowed to generate NF-e AR.', $order->getIncrementId()));
    }

    $request = new NfcePostRequest()
      ->setTipo(NfcePostRequest::TIPO_NUMBER_1)
      ->setNumero((string)$order->getIncrementId())
      ->setDataOperacao((new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s'))
      ->setContato($this->buildContact($order))
      ->setDesconto($this->getDiscountAmount($order))
      ->setDespesas($this->getAdditionalExpenses($order))
      ->setItens($this->buildItems($order));

    $transport = $this->buildTransport($order);
    if ($transport !== null) {
      $request->setTransporte($transport);
    }

    return $request;
  }

  private function buildContact(OrderInterface $order): NotasFiscaisContatoDTO {
    $address = $order->getBillingAddress() ?: $order->getShippingAddress();
    if (!$address) {
      throw new LocalizedException(__('A billing or shipping address is required to generate an NF-e.'));
    }

    $taxvat = $this->customerNormalizer->getTaxvat($order);
    if (empty($taxvat)) {
      throw new LocalizedException(__('A customer CPF/CNPJ is required to generate an NF-e.'));
    }

    $street = $address->getStreet() ?: [];
    $contactAddress = (new NotasFiscaisContatoEnderecoDTO())
      ->setEndereco((string)($street[0] ?? ''))
      ->setNumero((string)($street[1] ?? self::NI))
      ->setComplemento((string)($street[2] ?? self::NI))
      ->setBairro((string)($street[3] ?? self::NI))
      ->setCep((string)$address->getPostcode())
      ->setMunicipio((string)$address->getCity())
      ->setUf((string)$address->getRegionCode());

    if ($contactAddress->getEndereco() === '' || $contactAddress->getMunicipio() === '') {
      throw new LocalizedException(__('The customer address is incomplete for NF-e generation.'));
    }

    $customerName = $this->customerNormalizer->getCustomerName($address);
    if ($customerName === '') {
      throw new LocalizedException(__('A customer name is required to generate an NF-e.'));
    }

    $personType = $this->customerNormalizer->getDocumentType($taxvat);
    return (new NotasFiscaisContatoDTO())
      ->setNome($customerName)
      ->setTipoPessoa($personType)
      ->setNumeroDocumento($taxvat)
      ->setContribuinte(9)
      ->setTelefone((string)$address->getTelephone())
      ->setEmail((string)$address->getEmail())
      ->setEndereco($contactAddress);
  }

  private function buildItems(OrderInterface $order): array {
    $items = [];
    foreach ($order->getAllVisibleItems() as $orderItem) {
      $product = $this->productRepository->getById($orderItem->getProductId());
      $fiscalAttributes = $this->productNormalizer->normalize($product);

      $item = (new NotasFiscaisItemDTO())
        ->setCodigo((string)$orderItem->getSku())
        ->setDescricao((string)$orderItem->getName())
        ->setQuantidade((float)$orderItem->getQtyOrdered())
        ->setValor((float)$orderItem->getBasePriceInclTax())
        ->setUnidade($fiscalAttributes['unit'])
        ->setTipo($fiscalAttributes['type'])
        ->setClassificacaoFiscal($fiscalAttributes['ncm'])
        ->setOrigem($fiscalAttributes['source']);

      $cest = (string)$product->getNfeCest();
      if ($cest !== '') {
        $item->setCest($cest);
      }

      $items[] = $item;
    }

    /**
     * Gift Wrap AH
     */
    if ($order->getBaseGiftwrapAmount()) {
      $item = (new NotasFiscaisItemDTO())
        ->setCodigo('GIFTWRAP')
        ->setDescricao('Embalagem especial')
        ->setUnidade('UN')
        ->setClassificacaoFiscal('48195000')
        ->setOrigem('0')
        ->setQuantidade(1)
        ->setValor($order->getGiftwrapAmount())
        ->setTipo('P');

      $items[] = $item;
    }

    if ($items === []) {
      throw new LocalizedException(__('At least one visible order item is required to generate an NF-e.'));
    }

    return $items;
  }

  private function buildTransport(OrderInterface $order): ?NotasFiscaisTransportePostDTO {
    if (!$order->getShippingAddress()) {
      return null;
    }

    $shippingMapping = $this->helper->getShipToBling($order->getShippingMethod(), $order->getStoreId());
    if ($shippingMapping === null) {
      throw new LocalizedException(__('Order %1 - Shipping method not found in mapping.', $order->getIncrementId()));
    }

    $shippingAddress = $order->getShippingAddress();
    $street = $shippingAddress->getStreet() ?: [];
    $label = (new NotasFiscaisTransporteEtiquetaDTO())
      ->setEndereco((string)($street[0] ?? ''))
      ->setNumero((string)($street[1] ?? ''))
      ->setComplemento((string)($street[2] ?? ''))
      ->setBairro((string)($street[3] ?? ''))
      ->setMunicipio((string)$shippingAddress->getCity())
      ->setUf((string)$shippingAddress->getRegionCode())
      ->setCep((string)$shippingAddress->getPostcode());

    $transport = (new NotasFiscaisTransportePostDTO())
      ->setFretePorConta(0)
      ->setFrete((float)$order->getBaseShippingAmount())
      ->setTransportador((new NotasFiscaisTransporteTransportadorPostDTO())->setNome($shippingMapping->getCarrier()))
      ->setEtiqueta($label);

    $service = (new NotasFiscaisTransporteVolumePostDTO())->setServico($shippingMapping->getService());
    $transport->setVolumes([$service]);

    return $transport;
  }

  private function getDiscountAmount(OrderInterface $order): float {
    return abs(round(
      (float)$order->getBaseDiscountAmount()
      + (float)$order->getPayuBaseDiscountAmount()
      + (float)$order->getPagarmeBaseDiscountAmount(),
      2
    ));
  }

  private function getAdditionalExpenses(OrderInterface $order): float {
    return abs(round(
      (float)$order->getPayuBaseInterestAmount()
      + (float)$order->getPagarmeBaseInterestAmount(),
      2));
  }
}
