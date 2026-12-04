<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class BkashClient
{
    private string $baseUrl;
    private string $username;
    private string $password;
    private string $appKey;
    private string $appSecret;
    private string $defaultPayer;

    public function __construct(PDO $pdo)
    {
        $secrets = get_secrets();
        $dbSettings = [];
        try {
            foreach ($pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $row) {
                $dbSettings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
        }

        $this->baseUrl = rtrim((string)($secrets['bkash_base_url'] ?? 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout'), '/');
        $this->username = (string)($dbSettings['bkash_username'] ?? $secrets['bkash_username'] ?? '');
        $this->password = (string)($dbSettings['bkash_password'] ?? $secrets['bkash_password'] ?? '');
        $this->appKey = (string)($dbSettings['bkash_app_key'] ?? $secrets['bkash_app_key'] ?? '');
        $this->appSecret = (string)($dbSettings['bkash_app_secret'] ?? $secrets['bkash_app_secret'] ?? '');
        $this->defaultPayer = (string)($secrets['bkash_default_payer'] ?? '01709095666');
    }

    public function isConfigured(): bool
    {
        return $this->username !== '' && $this->password !== '' && $this->appKey !== '' && $this->appSecret !== '';
    }

    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', trim((string)$phone));
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '88')) {
            $digits = substr($digits, 2);
        }
        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }

    private function postJson(string $url, array $headers, array $payload): ?array
    {
        if (!function_exists('curl_init')) {
            return ['statusCode' => 'CURL_MISSING', 'statusMessage' => 'সার্ভারে PHP cURL এক্সটেনশন চালু নেই।'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 15,
        ]);
        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['statusCode' => 'NET_ERR', 'statusMessage' => 'বিকাশ সার্ভারের সাথে সংযোগ ব্যর্থ হয়েছে: ' . $curlErr];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    public function getToken(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'বিকাশ মার্চেন্ট কনফিগারেশন সেট করা হয়নি।'];
        }
        $res = $this->postJson(
            $this->baseUrl . '/token/grant',
            [
                'Content-Type: application/json',
                'Accept: application/json',
                'username: ' . $this->username,
                'password: ' . $this->password,
            ],
            [
                'app_key' => $this->appKey,
                'app_secret' => $this->appSecret,
            ]
        );

        if (!empty($res['id_token'])) {
            return ['ok' => true, 'token' => (string)$res['id_token']];
        }

        return [
            'ok' => false,
            'code' => (string)($res['statusCode'] ?? 'TOKEN_ERR'),
            'message' => (string)($res['statusMessage'] ?? $res['msg'] ?? 'বিকাশ টোকেন পাওয়া যায়নি।'),
        ];
    }

    public function createPayment(float $amount, string $invoiceNumber, string $callbackUrl, ?string $payerPhone): array
    {
        $tokenRes = $this->getToken();
        if (!$tokenRes['ok']) {
            return $tokenRes;
        }

        $payer = self::normalizePhone($payerPhone) ?: $this->defaultPayer;
        $res = $this->postJson(
            $this->baseUrl . '/create',
            [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: ' . $tokenRes['token'],
                'X-APP-Key: ' . $this->appKey,
            ],
            [
                'mode' => '0011',
                'payerReference' => $payer,
                'callbackURL' => $callbackUrl,
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => 'BDT',
                'intent' => 'sale',
                'merchantInvoiceNumber' => $invoiceNumber,
            ]
        );

        if (!empty($res['bkashURL']) && !empty($res['paymentID'])) {
            return [
                'ok' => true,
                'paymentID' => (string)$res['paymentID'],
                'bkashURL' => (string)$res['bkashURL'],
                'raw' => $res,
            ];
        }

        return [
            'ok' => false,
            'code' => (string)($res['statusCode'] ?? 'CREATE_ERR'),
            'message' => (string)($res['statusMessage'] ?? 'বিকাশ পেমেন্ট সেশন তৈরি করা যায়নি।'),
            'raw' => $res,
        ];
    }

    public function executePayment(string $paymentId): ?array
    {
        $tokenRes = $this->getToken();
        if (!$tokenRes['ok']) {
            return ['statusCode' => $tokenRes['code'] ?? 'TOKEN_ERR', 'statusMessage' => $tokenRes['message']];
        }

        return $this->postJson(
            $this->baseUrl . '/execute',
            [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: ' . $tokenRes['token'],
                'X-APP-Key: ' . $this->appKey,
            ],
            ['paymentID' => $paymentId]
        );
    }

    public static function errorDetails(string $code, string $rawMessage = ''): array
    {
        $map = [
            '2005' => [
                'title' => 'অপর্যাপ্ত ব্যালেন্স',
                'message' => 'আপনার বিকাশ অ্যাকাউন্টে পর্যাপ্ত ব্যালেন্স না থাকায় পেমেন্টটি সম্পন্ন করা যায়নি।',
                'suggestion' => 'বিকাশ অ্যাকাউন্টে টাকা যোগ (ক্যাশ-ইন) করে আবার চেষ্টা করুন।',
            ],
            '2023' => [
                'title' => 'পর্যাপ্ত ব্যালেন্স নেই',
                'message' => 'আপনার বিকাশ অ্যাকাউন্টে প্রয়োজনীয় ব্যালেন্স নেই।',
                'suggestion' => 'ব্যালেন্স চেক করে পুনরায় চেষ্টা করুন।',
            ],
            '2029' => [
                'title' => 'ভুল পিন বা ডুপ্লিকেট লেনদেন',
                'message' => 'ভুল পিন নম্বর দেওয়া হয়েছে অথবা একই তথ্য দিয়ে পুনরায় চেষ্টা করা হয়েছে।',
                'suggestion' => 'সঠিক পিন নম্বর দিয়ে কয়েক মিনিট পর আবার চেষ্টা করুন।',
            ],
            '5003' => [
                'title' => 'পেমেন্ট বাতিল করা হয়েছে',
                'message' => 'আপনি বিকাশ পেমেন্ট উইন্ডো থেকে লেনদেনটি বাতিল (Cancel) করেছেন।',
                'suggestion' => 'তহবিলে অংশগ্রহণ করতে নিচের ফর্ম থেকে আবার বিকাশ পেমেন্ট শুরু করতে পারেন।',
            ],
            '1004' => [
                'title' => 'সময়সীমা শেষ হয়ে গেছে',
                'message' => 'পেমেন্ট সম্পন্ন করার নির্ধারিত সময় শেষ হয়ে গেছে।',
                'suggestion' => 'দ্রুত ওটিপি এবং পিন দিয়ে পুনরায় চেষ্টা করুন।',
            ],
        ];

        if (isset($map[$code])) {
            return $map[$code];
        }

        return [
            'title' => 'পেমেন্ট সম্পন্ন হয়নি',
            'message' => $rawMessage !== '' ? $rawMessage : 'কারিগরি সমস্যার কারণে বিকাশ পেমেন্টটি সম্পন্ন হয়নি।',
            'suggestion' => 'দয়া করে আপনার বিকাশ ব্যালেন্স ও ইন্টারনেট সংযোগ যাচাই করে আবার চেষ্টা করুন। টাকা কেটে নেওয়া হলে অ্যাডমিনের সাথে যোগাযোগ করুন।',
        ];
    }
}
