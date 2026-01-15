<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Carbon\CarbonZone;
use Shoman4eg\Nalog\ApiClient;
use App\Models\Receipt;
use League\Csv\Reader;
use League\Csv\CharsetConverter;
use League\Csv\Exception;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;


class ReceiptsController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function convertDateFormat($inputDate)
    {
        try {
            $cleanedDate = Str::of($inputDate)->trim()->toString();
            
            // Парсим дату без принудительного перевода в UTC
            $date = Carbon::parse($cleanedDate);
            
            // Форматируем в ISO 8601, но без указания временной зоны (Z)
            return $date->format('Y-m-d\TH:i:s.000'); // Убрали \Z
            
        } catch (\Exception $e) {
            // Возвращаем текущую дату в локальном времени
            return now()->format('Y-m-d\TH:i:s.000');
        }
    }

public function import(Request $request)
{
    $request->validate([
        'csv_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        'receipt_title' => 'required|string',
        'received_payment' => 'sometimes|numeric',
    ]);

    try {
        $file = $request->file('csv_file');
        $extension = strtolower($file->getClientOriginalExtension());
        
        if (in_array($extension, ['xlsx', 'xls'])) {
            $filteredData = $this->processXlsxFile($file);
        } else {
            $filteredData = $this->processCsvFile($file);
        }
       

        return response()->json([
            'data' => [
                'data' => $filteredData,
                'receivedPayment' => $request->input('received_payment', 0),
                'receiptTitle' => $request->receipt_title,
            ],
            'receiptType' => false,
            'receiptId' => 0
        ]);

    } catch (Exception $e) {
        return response()->json([
            'message' => 'Ошибка обработки файла: ' . $e->getMessage()
        ], 400);
    }
}

private function processXlsxFile($file)
{
    // Загружаем файл
    $spreadsheet = IOFactory::load($file->getPathname());
    
    // Получаем второй лист по имени "Пополнение баланса"
    $sheet = $spreadsheet->getSheetByName('Пополнение баланса');
    
    if (!$sheet) {
        // Если лист не найден по имени, пробуем получить второй лист
        if ($spreadsheet->getSheetCount() >= 2) {
            $sheet = $spreadsheet->getSheet(1); // Второй лист (индекс 1)
        } else {
            $sheet = $spreadsheet->getActiveSheet(); // Или первый лист
        }
    }
 
    $filteredData = [];
    $id = 1;
    
    // Получаем все данные из листа
    $data = $sheet->toArray(null, true, true, true); // Возвращает массив с ключами A, B, C...

    // Пропускаем заголовок (первую строку)
    $firstRow = true;
    
    foreach ($data as $row) {
        if ($firstRow) {
            $firstRow = false;
            continue; // Пропускаем заголовок
        }
        
        // Получаем значения из столбцов A, B, C, F
        $date = $row['A'] ?? '';
        $description = $row['B'] ?? '';
        $amount = $row['C'] ?? '';
        $status = $row['F'] ?? ''; // Столбец F
        
        // Пропускаем пустые строки
        if (empty($date) && empty($description) && empty($amount)) {
            continue;
        }
                
        $name = $this->extractOrderName($description);
        
        // Преобразуем дату из Excel формата если нужно
        $formattedDate = $this->convertDateFormat($date);
        
        // Если дата в числовом формате Excel (например, 45291)
        if (is_numeric($date) && $date > 25569) {
            $formattedDate = $this->convertExcelDate($date);
        }
        
        if ($name != '' && number_format($amount ?? 0, 2, '.', '') != '0.00') {
            $filteredData[] = [
                'id' => $id++,
                'name' => $name,
                'price' => number_format($amount ?? 0, 2, '.', ''),
                'date' => $formattedDate,
            ];
        }
    }

    
    
    return $filteredData;
}

private function processCsvFile($file)
{
    // Старая логика обработки CSV (оставляем без изменений)
    $filePath = $file->getPathname();
    
    // Преобразуем файл в UTF-8 если нужно
    $this->convertFileToUtf8($filePath);
    
    $csv = Reader::createFromPath($filePath, 'r');
    
    // Автоопределение разделителя
    $delimiter = $this->detectDelimiter($filePath, ["\t", ",", ";"]);
    $csv->setDelimiter($delimiter);
    
    // Конвертер кодировки для CSV
    $charsetConverter = (new CharsetConverter())
        ->inputEncoding('UTF-8')
        ->outputEncoding('UTF-8');
    $csv->addFormatter($charsetConverter);
    
    $csv->setHeaderOffset(0);

    // Проверяем наличие необходимых колонок
    $headers = array_map('mb_strtolower', $csv->getHeader());
    $requiredColumns = ['дата', 'описание', 'сумма'];
    
    foreach ($requiredColumns as $column) {
        if (!in_array($column, $headers)) {
            throw new \Exception("Отсутствует обязательная колонка: {$column}");
        }
    }

    $records = $csv->getRecords();
    $filteredData = [];
    $id = 1;

    foreach ($records as $record) {
        $normalizedRecord = array_change_key_case($record, CASE_LOWER);
        
        $description = $normalizedRecord['Описание'] ?? '';
        if (str_contains($description, 'Вывод на карту') || 
            str_contains($description, 'Вывод на yescrow')) {
            continue;
        }

        $name = $this->extractOrderName($description);
        $date = $this->convertDateFormat($normalizedRecord['Дата']);

        if ($name != '' && number_format($normalizedRecord['Сумма'] ?? 0, 2, '.', '') != '0.00') {
            $filteredData[] = [
                'id' => $id++,
                'name' => $name,
                'price' => number_format($normalizedRecord['Сумма'] ?? 0, 2, '.', ''),
                'date' => $date,
            ];
        }
    }
    
    return $filteredData;
}

private function convertExcelDate($excelDate)
{
    // Конвертация даты из Excel формата
    if ($excelDate > 60) {
        $excelDate--;
    }
    
    $unixTimestamp = ($excelDate - 25569) * 86400;
    return date('Y-m-d', $unixTimestamp);
}


    private function extractOrderName(string $description): string
    {
        if (preg_match('/заказ "(.*?)"/u', $description, $matches)) {
            return $matches[1];
        }
        
        return $description;
    }

    private function detectDelimiter($filePath, $delimiters)
    {
        $file = new \SplFileObject($filePath);
        $firstLine = $file->fgets();
        $file = null;
        
        foreach ($delimiters as $delimiter) {
            if (substr_count($firstLine, $delimiter) > 0) {
                return $delimiter;
            }
        }
        
        return "\t";
    }

    private function convertFileToUtf8($filePath)
    {
        $fileContent = file_get_contents($filePath);
        $encoding = mb_detect_encoding($fileContent, ['UTF-8', 'Windows-1251', 'ISO-8859-1'], true);
        
        if ($encoding !== 'UTF-8') {
            $fileContent = mb_convert_encoding($fileContent, 'UTF-8', $encoding);
            file_put_contents($filePath, $fileContent);
        }
    }

    public function get()
    {
        $receipts = Receipt::where('id','!=',0)->orderBy('created_at', 'desc')->get();
        
        return response()->json(json_encode($receipts));
    }

    public function getData(Request $request) {
        //Получить данные по чеку используя id чека
        $receipt = Receipt::find($request->input('id'));   
        return response()->json(json_encode($receipt));
    }

    public function edit($id)
    {
        return view('moynalog',['id' => $id]);
    }
 
    public function add()
    {
        return view('moynalog',['id' => 0]);
    }
  
    public function delReceipt($id)
    {
        $receipt = Receipt::where('id', $id)->first();
        if (isset($receipt->id) && $receipt->id !== null) {
            Receipt::destroy($id);
        }

        return response()->json('{"status":"deleted"}');
    }
    
    public function save(Request $request)
    {
        
        $user = auth()->user();
               
        if ($request->input('receiptType'))
        {
            $receipt = new Receipt;
            $receipt->title = $request->input('data')['receiptTitle'];
            $receipt->id_user = $user['id'];
            $receipt->receivedPayment = $request->input('data')['receivedPayment'];
            $receipt->data = json_encode($request->input('data')['data']);
            $receipt->save();
            $receoptId = $receipt->id;
            
            return response()->json(["status" => true, "receiptId" => $receoptId, "action" => "insert"]);

        } else {
            
            $receipt = Receipt::find($request->input('receiptId'));                       
            $receipt->title = $request->input('data')['receiptTitle'];
            $receipt->id_user = $user['id'];
            $receipt->receivedPayment = $request->input('data')['receivedPayment'];
            $receipt->data = json_encode($request->input('data')['data']);
            $receipt->save();
            $receoptId = $request->input('receiptId');

            return response()->json(["status" => true, "receiptId" => $receoptId, "action" => "update"]);            

        }
    }

    public function delReceiptItem($receiptUuid)
    {
        //date_default_timezone_set('Europe/Moscow');        

        require_once('moynalog/vendor/autoload.php');

        $apiClient = ApiClient::create();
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

        // Причина отмены: "Чек выдан ошибочно"
        $comment = \Shoman4eg\Nalog\Enum\CancelCommentType::CANCEL;
        // Причина отмены: "Возврат денежных средств"
        //$comment = \Shoman4eg\Nalog\Enum\CancelCommentType::REFUND;

        // Код партнёра (по умолчанию: null)
        $partnerCode = null;
        // Дата совершения возврата (по умолчанию: now)
        //$operationTime = new \DateTimeImmutable('now');
        // Дата запроса отмены чека (по умолчанию: now)
        $requestTime = new \DateTimeImmutable('now');

        // Отмена чека
       
            $incomeInfo = $apiClient->income()->cancel(
                $receiptUuid,
                $comment,
                //$operationTime,
                $requestTime,
                $partnerCode
            );  
    
            $result = $incomeInfo->getCancellationInfo();
            
        

        return response()->json(json_encode($result));
        //return $id;
    }

    public function send(Request $request)
    {
     //*** Не отправляет его если он еще не сохранен а сохраняет его 

        // Необходимо выставить часовой пояс для корректного формирования дат в чеках
        // Можно установить с помощью функции date_default_timezone_set
        //date_default_timezone_set('Europe/Moscow');

        
        require_once('moynalog/vendor/autoload.php');
        $user = auth()->user();
               
        if ($request->input('receiptType'))
        {
            //Новый чек
            $receipt = new Receipt;
            $receipt->title = $request->input('data')['receiptTitle'];
            $receipt->id_user = $user['id'];
            $receipt->receivedPayment = $request->input('data')['receivedPayment'];
            $receipt->data = json_encode($request->input('data')['data']);
            $receipt->save();
            $receoptId = $receipt->id;

            return response()->json(["status" => true, "receiptId" => $receoptId, "action" => "insert"]);
        } else {
            //Чек уже существует сохраяем изменения            
            $receipt = Receipt::find($request->input('receiptId'));           
            $receipt->title = $request->input('data')['receiptTitle'];
            $receipt->id_user = $user['id'];
            $receipt->receivedPayment = $request->input('data')['receivedPayment'];
            $receipt->data = json_encode($request->input('data')['data']);
            $receipt->save();
            $receoptId = $request->input('receiptId');
            
            $apiClient = ApiClient::create();
            $username = '344109864000';
            $password = 'K6DHgcI*c9RH';
            
            
            $receiptsArray = $request->input('data')['data'];



            foreach($receiptsArray as $receiptKey => $receiptData)
            {
                

                try {
                    // Запрос accessToken
                    $accessToken = $apiClient->createNewAccessToken($username, $password);
                } catch (\Shoman4eg\Nalog\Exception\Domain\UnauthorizedException $e) {
                    var_dump($e->getMessage());
                }
                
                // Аутентификация с помощью accessToken
                $apiClient->authenticate($accessToken);
    
                $moynalogdebug = '';                
                
                $date = Carbon::parse(strtotime($receiptData['date']));
              
                //$date->setTimezone('Europe/Moscow');
                //$date->addHours(3);
                $date = $date->toDateTimeImmutable(); 
               
               //echo($date->format('Y-m-d H:i:s')."\n");

               $name = $receiptData['name']; // Наименование
               $amount = $receiptData['price']; // Стоимость
               $quantity = 1; // Количество
               $operationTime = $date;

               
                if (!isset($receiptData['approvedReceiptUuid']) && empty($receiptData['approvedReceiptUuid']))
                {
                    // Создание чека
                    $createdIncome = $apiClient->income()->create(
                        $name,
                        $amount,
                        $quantity,
                        $operationTime
                    ); 

                    $receiptUuid = $createdIncome->getApprovedReceiptUuid();//id чека
                    if (isset($receiptUuid))
                    {
              
                        $receiptsArray[$receiptKey]['approvedReceiptUuid'] = $receiptUuid;
                        $receipt->data = json_encode($receiptsArray);
                        //print_r($receipt->data);
                        $receipt->save();

                    }

                }

              

              
               

              
  
            }
            return response()->json(["status" => true, "receiptId" => $receoptId, "action" => "update"]);            

        }
    }

}