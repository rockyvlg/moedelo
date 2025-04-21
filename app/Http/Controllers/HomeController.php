<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Shoman4eg\Nalog\ApiClient;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        return view('home', ['receipt' => '{"test"}']);
    }

    public function sendMoyNalog()
    {
        require_once('moynalog/vendor/autoload.php');
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);        
return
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
        print_r($accessToken);

        /*exit();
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
        */
    }

    
}
