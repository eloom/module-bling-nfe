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

namespace Eloom\BlingNfe\Service;

use Eloom\Bling\Helper\BlingApiError;
use Eloom\Bling\Helper\Data as Helper;
use Eloom\BlingApi\Api\NotasFiscaisEletrnicasApi;
use Eloom\BlingApi\ApiException;
use Eloom\BlingApi\Configuration;
use Eloom\BlingApi\Model\ErrorResponse;
use Eloom\BlingApi\Model\NfceIdNotaFiscalConsumidorGet200ResponseData;
use Eloom\BlingApi\Model\NfcePost201Response;
use Eloom\BlingApi\Model\NfcePostRequest;
use GuzzleHttp\Client;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class NfeService {

  const BLING_REQUEST_INTERVAL_MICROSECONDS = 500000;

  public function __construct(private Helper          $helper,
                              private BlingApiError   $blingApiError,
                              private LoggerInterface $logger) {
  }

  public function create($storeId, NfcePostRequest $request): NfcePost201ResponseData {
    try {
      $accessToken = $this->helper->getAccessToken($storeId);
      $config = Configuration::getDefaultConfiguration()->setAccessToken($accessToken);
      $api = new NotasFiscaisEletrnicasApi(new Client(), $config);
      $response = $api->nfePost($request);

      if ($response instanceof ErrorResponse) {
        throw new LocalizedException(__($this->blingApiError->getErrors($response)), new \Exception($response->getMessage()));
      }
    } catch (ApiException $e) {
      throw new LocalizedException(__($this->blingApiError->getMessageByException($e)), $e);
    }

    return $response->getData();
  }

  public function get($storeId, string $blingId): NfceIdNotaFiscalConsumidorGet200ResponseData {
    try {
      $accessToken = $this->helper->getAccessToken($storeId);
      $config = Configuration::getDefaultConfiguration()->setAccessToken($accessToken);
      $apiInstance = new NotasFiscaisEletrnicasApi(new Client(), $config);
      $response = $apiInstance->nfeIdNotaFiscalGet($blingId);

      if ($response instanceof ErrorResponse) {
        throw new LocalizedException(__($this->blingApiError->getErrors($response)), new \Exception($response->getMessage()));
      }
    } catch (ApiException $e) {
      throw new LocalizedException(__($this->blingApiError->getMessageByException($e)), $e);
    }

    return $response->getData();
  }
}
