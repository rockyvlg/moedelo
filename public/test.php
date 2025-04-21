<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once('moynalog/vendor/autoload.php');

use Shoman4eg\Nalog\ApiClient;

$apiClient = ApiClient::create();
//344109864000 K6DHgcI*c9RH
$username = '344109864000';
$password = 'K6DHgcI*c9RH';


try {
    // Запрос accessToken
    $accessToken = $apiClient->createNewAccessToken($username, $password);
} catch (\Shoman4eg\Nalog\Exception\Domain\UnauthorizedException $e) {
    var_dump($e->getMessage());
}

// Аутентификация с помощью accessToken
$apiClient->authenticate($accessToken);
exit();
    $name = 'Работы по сайту'; // Наименование
    $amount = 100; // Стоимость
    $quantity = 1; // Количество
    $operationTime = new DateTimeImmutable('2024-09-24 17:00:00'); // Дата продажи
    
    // Создание чека
    $createdIncome = $apiClient->income()->create(
        $name,
        $amount,
        $quantity,
        $operationTime
    );
    
    // UUID чека для операций запроса данных чека или его отмены
    $receiptUuid = $createdincome->getApprovedReceiptUuid();    
    print_r($receiptUuid);

