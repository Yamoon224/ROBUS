<?php

namespace App\Http\Controllers\Api;

use App\Events\AdminNotifEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\InterTransactionSingleCollection;
use App\Http\Resources\OneXbetSingleCollection;
use App\Http\Resources\WithTransactionSingleCollection;
use App\Http\Resources\DjamoTransactionSingleCollection;
use App\Http\Resources\VirementTransactionSingleCollection;
use App\Http\Resources\WithBankSendSingleCollection;
use App\Http\Resources\PaymentSingleCollection;
use App\Http\Resources\PhoneCreditSingleCollection;
use App\Http\Resources\ReloadCardSingle;
use App\Http\Resources\ReloadCartCollection;
use App\Http\Resources\ReloadSingleCollection;
use App\Http\Resources\RemonteSingleCollection;
use App\Http\Resources\TransactionSingleCollection;
use App\Http\Resources\UnderCollection;
use App\Http\Resources\UnderDistributorCollection;
use App\Http\Resources\UserSingleCollection;
use App\Http\Resources\VirementSingleCollection;
use App\Http\Resources\WalletSingleCollection;
use App\Http\Resources\WaveSingleCollection;
use App\Http\Resources\PixelMobileZoneSingleCollection;
use App\Http\Services\AuthenticationService;
use App\Http\Services\OperatorRestrictionService;
use App\Http\Services\RobusTransactionService;
use App\Http\Services\TransactionsAccountService;
use App\Http\Services\ValidateDailyLimitService;
use App\Mail\NewAdmin;
use App\Mail\UvSend;
use App\Models\AppComZoneStatus;
use App\Models\AppMasterStatus;
use App\Models\AppStatus;
use App\Models\Banks\BankCard;
use App\Models\Kyc;
use App\Models\Sid\SidUser;
use App\Models\Wallets\Wallet;
use App\Models\Wallets\WalletBank;
use App\Models\Wallets\WalletDeposit;
use App\Models\Wallets\WalletInter;
use App\Models\Wallets\WalletPayment;
use App\Models\Wallets\WalletPhoneCredit;
use App\Models\Wallets\WalletReload;
use App\Models\Wallets\WalletTransaction;
use App\Models\Wallets\WalletWave;
use App\Models\Wallets\WalletPush;
use App\Models\Wallets\WalletDjamo;
use App\Models\Wallets\WalletTresortMoney;
use App\Models\Wallets\WalletVersement;
use App\Models\Wallets\WalletBankSend;
use App\Models\PixelMobileZoneTransfer;
use App\Models\Wallets\WalletXbet;
use App\Models\Wallets\WalletCommission;
use App\Models\Wallets\WalletAdmin;
use App\Models\WithMerchant;
use App\Notifications\AdminNotification;
use App\Notifications\UserNotification;
use App\Traits\InitializeAppStatusTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{

    use InitializeAppStatusTrait;

    /** @var  TransactionRepository */
    protected $transactionAccount;
    protected $validatedamountDays;
    protected $robusTransactionService;
    protected $authService;
    protected $operatorRestrictionService;
    protected $appStatusResult;
    protected array $comZoneTransactionModels = [
        'transactions' => WalletTransaction::class,
        'credits' => WalletPhoneCredit::class,
        'paiements' => WalletPayment::class,
        'internationals' => WalletInter::class,
        'rechargements' => WalletReload::class,
        'virements' => WalletBank::class,
        'commandes' => WalletDeposit::class,
        'push' => WalletPush::class,
        'djamo' => WalletDjamo::class,
        'xbets' => WalletXbet::class,
        'bank_sends' => WalletBankSend::class,
        'wave' => WalletWave::class,
        'tresort_money' => WalletTresortMoney::class,
        'versements' => WalletVersement::class,
    ];
    protected array $comZoneTransactionLabels = [
        'transactions' => 'DEPOT',
        'credits' => 'CREDIT TELEPHONIQUE',
        'paiements' => 'PAIEMENT DE FACTURE',
        'internationals' => 'TRANSFERT INTERNATIONAL',
        'rechargements' => 'RECHARGEMENT',
        'virements' => 'Active Virements',
        'commandes' => 'Active Commande',
        'push' => 'Active Push',
        'djamo' => 'Active Djamo',
        'xbets' => 'XBET',
        'bank_sends' => 'Active Bank Send',
        'wave' => 'Active Wave',
        'tresort_money' => 'Active Tresort Money',
        'versements' => 'VERSEMENT BANCAIRE',
    ];

    public function __construct(
        TransactionsAccountService $transactionAccount,
        ValidateDailyLimitService $validatedamountDays,
        RobusTransactionService $robusTransactionService,
        AuthenticationService $authService,
        OperatorRestrictionService $operatorRestrictionService,

    ) {
        $this->transactionAccount = $transactionAccount;
        $this->validatedamountDays = $validatedamountDays;
        $this->robusTransactionService = $robusTransactionService;
        $this->authService = $authService;
        $this->operatorRestrictionService = $operatorRestrictionService;
        $this->initializeAppStatus($this->authService);
    }

    /**
     * @OA\GET(
     *      path="/user/dashboard",
     *      tags={"Dashbord"},
     *      summary="DashBord user",
     *      description="Tableau de bord du clients",
     * @OA\Response(
     *          response=200,
     *          description="success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="number", example=1),
     *              @OA\Property(property="Wallet_id", type="string", example="CIERDSD5"),
     *              @OA\Property(property="amount", type="float", example="0"),
     *              @OA\Property(property="status", type="boolean", example="true"),
     *              @OA\Property(property="info_user", type="string", example="Fisrtname , lastname , phone"),
     *              @OA\Property(property="created_at", type="string", example="2022-08-11T09:25:53.000000Z")
     *          )
     *     ),
     *   @OA\Response(
     *          response=333,
     *          description="Code does not match."
     *      ),
     * @OA\Response(
     *      response=433,
     *      description="Bad Request"
     *   ),
     * @OA\Response(
     *      response=404,
     *      description="not found"
     *   ),
     * 
     *  ),
     */

    public function messages_send()
    {

        return response()->json([
            'data' => robus()
                ->notifications()
                ->where('is_interface', true)
                ->latest()
                ->take(3)
                ->get(),

            'status' => true,
        ]);
    }
    public function dashboard()
    {


        $wallet_solde = Wallet::where('sid_user_id', robus()->id)->first();
        $dashboard_data['wallet_user'] = new WalletSingleCollection($wallet_solde);
        $walletTransaction = $this->transactionAccount->getUserTransactions(WalletTransaction::class, $wallet_solde, 'num_wallet');
        $walletPayment = $this->transactionAccount->getUserAllTransactions(WalletPayment::class, $wallet_solde);
        $walletBank = $this->transactionAccount->getUserAllTransactions(WalletBank::class, $wallet_solde);
        $walletPhone = $this->transactionAccount->getUserAllTransactions(WalletPhoneCredit::class, $wallet_solde);
        $walletReload = $this->transactionAccount->getUserTransactions(WalletReload::class, $wallet_solde, 'account_wallet');
        $walletReloadCard = $this->transactionAccount->getUserAllTransactions(WalletDeposit::class, $wallet_solde);
        $walletInter = $this->transactionAccount->getUserTransactions(WalletInter::class, $wallet_solde, 'number_compte');
        $walletOrderCarte = $this->transactionAccount->getUserAllTransactions(BankCard::class, $wallet_solde);
        $walletRemonte = $this->transactionAccount->getUserRemonte(WithMerchant::class, robus()->id);
        $wallet1xbets = $this->transactionAccount->getUserAllTransactions(WalletXbet::class, $wallet_solde);
        $walletWave = $this->transactionAccount->getUserAllTransactions(WalletWave::class, $wallet_solde);
        // New Transactions
        $walletPush = $this->transactionAccount->getUserAllTransactions(WalletPush::class, $wallet_solde);
        $walletDjamo = $this->transactionAccount->getUserAllTransactions(WalletDjamo::class, $wallet_solde);
        $walletTresorMoney = $this->transactionAccount->getUserAllTransactions(WalletTresortMoney::class, $wallet_solde);
        $walletVirements = $this->transactionAccount->getUserAllTransactions(WalletVersement::class, $wallet_solde);
        $walletBankSend = $this->transactionAccount->getUserAllTransactions(WalletBankSend::class, $wallet_solde);


        $dashboard_data['Transactions'] = TransactionSingleCollection::collection($walletTransaction);
        $dashboard_data['Commission remonté'] = RemonteSingleCollection::collection($walletRemonte);
        $dashboard_data['Paiements'] = PaymentSingleCollection::collection($walletPayment);
        $dashboard_data['Versements'] = VirementSingleCollection::collection($walletBank);
        $dashboard_data['Credit telephoniques'] = PhoneCreditSingleCollection::collection($walletPhone);
        $dashboard_data['Rechargement de carte'] = ReloadCardSingle::collection($walletReloadCard);
        $dashboard_data['Rechargement d\'UV'] = ReloadSingleCollection::collection($walletReload);
        $dashboard_data['Commande de carte'] = ReloadCartCollection::collection($walletOrderCarte);
        $dashboard_data['1xbet'] = OneXbetSingleCollection::collection($wallet1xbets);
        $dashboard_data['Achat UV wave'] = WaveSingleCollection::collection($walletWave);
        $dashboard_data['Transfers inter'] = InterTransactionSingleCollection::collection($walletInter);

        // new Transactions
        $dashboard_data['Push'] = WithTransactionSingleCollection::collection($walletPush);
        $dashboard_data['Djamo'] = DjamoTransactionSingleCollection::collection($walletDjamo);
        $dashboard_data['Tresort Money'] = WithTransactionSingleCollection::collection($walletTresorMoney);
        $dashboard_data['Virements'] = VirementTransactionSingleCollection::collection($walletVirements);
        $dashboard_data['Bank send'] = WithBankSendSingleCollection::collection($walletBankSend);


        return response()->json([
            'success' => true,
            'historicals' =>  $dashboard_data,
        ], 200);
    }


    public function locations_unders()
    {

        try {

            $userId = robus()->id;
            $is_user = SidUser::find($userId);

            if (!$is_user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Utilisateur non trouvé'
                ], 404);
            }

            $query = SidUser::where('is_under_distributer', true)
                ->where('status', true)
                ->where('country_id', $is_user->country_id);

            if ($is_user->city_id !== 2) {
                $query = $query->groupBy('city_id');
            } else {
                $query = $query->groupBy('zone');
            }

            $results = $query->get();

            return response()->json([
                'success' => true,
                'user' => new UnderDistributorCollection($results)
            ]);
        } catch (\Exception $exception) {
            $message = __('message.is not Une erreur est survenue. Veuillez réessayer.');
            return json_message_response(false, $message, 333);
        }
    }


    public function position_unders(Request $request)
    {

        try {

            $user = SidUser::find(robus()->id);

            $user->update([
                'longitude' => $request->longitude,
                'latitude' => $request->latitude,
            ]);

            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Les informations sur la position ont été mises à jour avec succès',
                'user' => new UserSingleCollection($user)
            ], 200);
        } catch (\Exception $exception) {
            $message = __('message.is not Une erreur est survenue. Veuillez réessayer.');
            return json_message_response(false, $message, 333);
        }
    }

    public function locations_unders_zone(string $zone)
    {

        try {


            $userId = robus()->id;
            $is_user = SidUser::find($userId);;

            if (!$is_user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Utilisateur non trouvé'
                ], 404);
            }

            $query = SidUser::where('is_under_distributer', true)
                ->where('country_id', $is_user->country_id)
                ->where('zone', $zone)
                ->get();

            if (!$query) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pas d\utilisateur dans cette zone'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'user' => new UnderDistributorCollection($query)
            ]);
        } catch (\Exception $exception) {
            $message = __('message.is not Une erreur est survenue. Veuillez réessayer.');
            return json_message_response(false, $message, 333);
        }
    }

    public function dashboardCommissions()
    {



        $commissions = [
            'Dépôts' => $this->transactionAccount->getTodayTransactionRobusDepotCommissionAmountTotal(WalletTransaction::class),
            'Retraits' => $this->transactionAccount->getTodayTransactionRobusRetraitCommissionAmountTotal(WalletTransaction::class),
            'Moneys' => $this->transactionAccount->getTodayTransactionMobileCommissionAmountTotal(WalletTransaction::class),
            'Paiements' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletPayment::class),
            'Virements' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletBank::class),
            '1xbet' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletXbet::class),
            'Crédits' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletPhoneCredit::class),
            'Rechargements' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletDeposit::class),
            'Commande de carte' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(BankCard::class),
            'International' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletInter::class),
            'Tresort Money' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletTresortMoney::class),
            'Push' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletPush::class),
            'Djamo' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletDjamo::class),
            'BankSend' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletBankSend::class),
            'Envoi Mobile Zone' => $this->transactionAccount->getTodayTransactionCommissionAmountTotal(PixelMobileZoneTransfer::class),
            'Pixel Innov' => $this->transactionAccount->getTodayPixelInnovCommissionAmountTotal(),
            // 'Commission remonté' => RemonteSingleCollection::collection($this->transactionAccount->getUserRemonte(WithMerchant::class, robus()->id)),
        ];

        $is_under = robus()->is_under_distributer;
        return response()->json([
            'success' => true,
            'commissions' => $is_under ? $commissions : "Vous devez être un sous-distributeur pour accéder à ce tableau de bord.",
        ], 200);
    }



    public function dashboard_historique()
    {

        $wallet_user =  robus();
        $wallet_solde = Wallet::where('sid_user_id', $wallet_user->id)->first();
        $dashboard_data['wallet_user'] = new WalletSingleCollection($wallet_solde);

        $page = request()->query('page', 1);        // pageKey de Flutter
        $perPage = request()->query('per_page', 20); // _pageSize Flutter

        $walletTransaction =  WalletTransaction::where('wallet_id', $wallet_solde->id)
            ->orWhere('num_wallet', $wallet_solde->wallet_id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $walletPayment = $this->transactionAccount->getTransactionsPaginatedWallet(WalletPayment::class, $wallet_solde->id, $page, $perPage);
        $walletPush = $this->transactionAccount->getTransactionsPaginatedWallet(WalletPush::class, $wallet_solde->id, $page, $perPage);
        $walletTresortMoney = $this->transactionAccount->getTransactionsPaginatedWallet(WalletTresortMoney::class, $wallet_solde->id, $page, $perPage);
        $walletDjamo = $this->transactionAccount->getTransactionsPaginatedWallet(WalletDjamo::class, $wallet_solde->id, $page, $perPage);
        $walletVirement = $this->transactionAccount->getTransactionsPaginatedWallet(WalletVersement::class, $wallet_solde->id, $page, $perPage);
        $walletBankSend = $this->transactionAccount->getTransactionsPaginatedWallet(WalletBankSend::class, $wallet_solde->id, $page, $perPage);
        $walletBank = $this->transactionAccount->getTransactionsPaginatedWallet(WalletBank::class, $wallet_solde->id, $page, $perPage);
        $walletPhone = $this->transactionAccount->getTransactionsPaginatedWallet(WalletPhoneCredit::class, $wallet_solde->id, $page, $perPage);
        $walletReload = WalletReload::where('wallet_id', $wallet_solde->id)
            ->orWhere('account_wallet', $wallet_solde->wallet_id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
        $wallet1xbets = $this->transactionAccount->getTransactionsPaginatedWallet(WalletXbet::class, $wallet_solde->id, $page, $perPage);

        $walletReloadCard = $this->transactionAccount->getTransactionsPaginatedWallet(WalletDeposit::class, $wallet_solde->id, $page, $perPage);

        $walletInter = WalletInter::where('wallet_id', $wallet_solde->id)
            ->orWhere('number_compte', $wallet_solde->wallet_id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $mobileZoneTransfers = PixelMobileZoneTransfer::where('wallet_id', $wallet_solde->id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $walletOrderCarte = $this->transactionAccount->getTransactionsPaginatedWallet(BankCard::class, $wallet_solde->id, $page, $perPage);


        $walletRemonte = WithMerchant::where('sid_user_id', $wallet_user->id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);


        // La somme des commissions parcourt 13 tables : l'écran Historique (light=1) n'en a pas besoin.
        $som_commissions = request()->boolean('light') ? 0 :
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletTransaction::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletPayment::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletBank::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletPhoneCredit::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletDeposit::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(BankCard::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletPush::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletDjamo::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletXbet::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletTresortMoney::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletVersement::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletBankSend::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(WalletInter::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(PixelMobileZoneTransfer::class) +
            $this->transactionAccount->getTransactionCommissionAmountTotal(\App\Models\Wallets\WalletPixelReload::class);


        $transformPaginate = function ($paginator, $collectionClass) {
            return [
                'data' => $collectionClass::collection($paginator),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ];
        };

        $dashboard_data['Transactions'] = $transformPaginate($walletTransaction, TransactionSingleCollection::class);
        $dashboard_data['Push'] = $transformPaginate($walletPush, WithTransactionSingleCollection::class);
        $dashboard_data['Djamo'] = $transformPaginate($walletDjamo, DjamoTransactionSingleCollection::class);
        $dashboard_data['Virements'] = $transformPaginate($walletVirement, VirementTransactionSingleCollection::class);
        $dashboard_data['Tresort Money'] = $transformPaginate($walletTresortMoney, WithTransactionSingleCollection::class);
        $dashboard_data['Commission remonté'] = $transformPaginate($walletRemonte, RemonteSingleCollection::class);
        $dashboard_data['Paiements'] = $transformPaginate($walletPayment, PaymentSingleCollection::class);
        $dashboard_data['1xbet'] = $transformPaginate($wallet1xbets, OneXbetSingleCollection::class);
        $dashboard_data['Versements'] = $transformPaginate($walletBank, VirementSingleCollection::class);
        $dashboard_data['Credit telephoniques'] = $transformPaginate($walletPhone, PhoneCreditSingleCollection::class);
        $dashboard_data['Rechargement de carte'] = $transformPaginate($walletReloadCard, ReloadCardSingle::class);
        $dashboard_data['Rechargement d\'UV'] = $transformPaginate($walletReload, ReloadSingleCollection::class);
        $dashboard_data['Commande de carte'] = $transformPaginate($walletOrderCarte, ReloadCartCollection::class);
        $dashboard_data['Transfers inter'] = $transformPaginate($walletInter, InterTransactionSingleCollection::class);
        $dashboard_data['Bank send'] = $transformPaginate($walletBankSend, WithBankSendSingleCollection::class);
        $dashboard_data['Envoi Mobile Zone'] = $transformPaginate($mobileZoneTransfers, PixelMobileZoneSingleCollection::class);

        return response()->json([
            'success' => true,
            'historicals' =>  $dashboard_data,
            'som_commission' =>  $som_commissions . ' ' . Auth::guard('api')->user()->wallet->currencie->code,
        ], 200);
    }

    public function BlockCommissions()
    {

        $userId = robus()->id;

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non trouvé.',
            ], 404);
        }

        $commissions = $this->operatorRestrictionService->getActiveButtons($userId);

        $is_under = robus()->is_under_distributer;

        return response()->json([
            'success' => true,
            'blockCommissions' => $is_under ? $commissions : "Vous devez être un sous-distributeur pour accéder à ce tableau de bord.",
        ], 200);
    }

    public function commissionsWalletTotal()
    {
        $user = robus();

        if (!$user || !$user->is_under_distributer) {
            return response()->json([
                'success' => false,
                'message' => 'Vous devez être un sous-distributeur pour accéder à cette ressource.',
            ], 403);
        }

        $walletCommission = WalletCommission::find(1);
        $globalPool = $walletCommission ? (float)$walletCommission->amount : 0.0;

        $wallet = $user->wallet;
        $walletId = $wallet ? $wallet->id : null;

        $sdCommissionTotal = 0.0;
        if ($walletId) {
            $models = [
                WalletTransaction::class,
                WalletPayment::class,
                WalletBank::class,
                WalletXbet::class,
                WalletPhoneCredit::class,
                WalletDeposit::class,
                WalletInter::class,
                WalletPush::class,
                WalletDjamo::class,
                WalletBankSend::class,
                // Mêmes services que « Commission totale » (som_commission)
                BankCard::class,
                WalletVersement::class,
                WalletTresortMoney::class,
            ];
            $models[] = PixelMobileZoneTransfer::class;
            $models[] = \App\Models\Wallets\WalletPixelReload::class;
            foreach ($models as $model) {
                $sdCommissionTotal += (float)$model::where('wallet_id', $walletId)
                    ->where('status', 'SUCCESS')
                    ->sum('commissions');
            }
        }

        // La carte « Compte commissions total » de l'app lit 'wallet_commission_pool' : elle doit montrer
        // les commissions du sous-distributeur (comme « Commission totale »), pas le solde global SD TOTAL.
        return response()->json([
            'success' => true,
            'wallet_commission_pool' => $sdCommissionTotal,
            'sd_commission_total' => $sdCommissionTotal,
            'sd_total_account' => $globalPool,
        ], 200);
    }

    public function remonteCommissions($gain_amount, $commissions)
    {


        try {


            $check = SidUser::find(robus()->id);

            if (!$check) {
                return response()->json([
                    'success' => false,
                    'message' => 'Utilisateur non trouvé.',
                ]);
            }

            $amount_solde = (float)robus()->wallet->amount + (float)$gain_amount;
            $walletTransactionDepot = $this->transactionAccount->getTodayTransactionRobusDepotCommissionAmountTotal(WalletTransaction::class);
            $walletTransactionRetrait = $this->transactionAccount->getTodayTransactionRobusRetraitCommissionAmountTotal(WalletTransaction::class);
            $walletTransactionMobile = $this->transactionAccount->getTodayTransactionMobileCommissionAmountTotal(WalletTransaction::class);
            $walletPayment = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletPayment::class);
            $walletBank = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletBank::class);
            $walletPhone = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletPhoneCredit::class);
            $walletReloadCard = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletDeposit::class);
            $walletInter = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletInter::class);
            $walletOrderCarte = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(BankCard::class);
            $walletXbet = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletXbet::class);

            $walletPush = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletPush::class);
            $walletTresort = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletTresortMoney::class);
            $walletDjamo = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletDjamo::class);
            $walletBankSend = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(WalletBankSend::class);
            $walletMobileZone = $this->transactionAccount->getTodayTransactionCommissionAmountTotal(PixelMobileZoneTransfer::class);
            $walletPixelInnov = $this->transactionAccount->getTodayPixelInnovCommissionAmountTotal();

            if ($gain_amount <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => ('Le montant de la commission est invalide ou null !!')
                ]);
            }


            if ($commissions == "Commission sur Paiements" &&  $walletPayment != 0) {

                $gain_amount =  $walletPayment;
            } else if ($commissions == "Commission sur Crédits" &&  $walletPhone != 0) {

                $gain_amount =  $walletPhone;
            } else if ($commissions == "Commission sur International" &&  $walletInter != 0) {

                $gain_amount =  $walletInter;
            } else if ($commissions == "Commission sur Virements" &&  $walletBank != 0) {

                $gain_amount =  $walletBank;
            } else if ($commissions == "Commission sur Rechargements" &&  $walletReloadCard != 0) {

                $gain_amount =  $walletReloadCard;
            } else if ($commissions == "Commission sur Depots" &&  $walletTransactionDepot != 0) {
                $gain_amount =  $walletTransactionDepot;
            } else if ($commissions == "Commission sur Retraits" &&  $walletTransactionRetrait != 0) {

                $gain_amount =  $walletTransactionRetrait;
            } else if ($commissions == "Commission sur Moneys" &&  $walletTransactionMobile != 0) {

                $gain_amount =  $walletTransactionMobile;
            } else if ($commissions == "Commission sur Commande de carte" &&  $walletOrderCarte != 0) {

                $gain_amount =  $walletOrderCarte;
            } else if ($commissions == "Commission sur Push" &&  $walletPush != 0) {

                $gain_amount =  $walletPush;
            } else if ($commissions == "Commission sur Tresort Money" &&  $walletTresort != 0) {

                $gain_amount =  $walletTresort;
            } else if ($commissions == "Commission sur Djamo" &&  $walletDjamo != 0) {

                $gain_amount =  $walletDjamo;
            } else if ($commissions == "Commission sur Bank send" &&  $walletBankSend != 0) {

                $gain_amount =  $walletBankSend;
            } else if ($commissions == "Commission sur Xbet" &&  $walletXbet != 0) {

                $gain_amount =  $walletXbet;
            } else if ($commissions == "Commission Envoi Mobile Zone" &&  $walletMobileZone != 0) {

                $gain_amount =  $walletMobileZone;
            } else if ($commissions == "Commission Pixel Innov" &&  $walletPixelInnov != 0) {

                $gain_amount =  $walletPixelInnov;
            } else {
                return response()->json([
                    'success' => false,
                    'message' => ('Il est essentiel de connaître le type de commission et le montant !')
                ]);
            }

            $withRemonte = $this->transactionAccount->createWithCommission($amount_solde, $gain_amount,  $commissions);

            if ($withRemonte !== null) {

                $this->transactionAccount->updateWallet($withRemonte);

                // Débit du compte des commissions total et versement admin.
                // Pixel Innov / Mobile Zone : le compte SD TOTAL a déjà été débité de la part du
                // sous-distributeur au moment de l'opération, il ne faut pas le débiter une 2e fois.
                if (!in_array($commissions, ['Commission Pixel Innov', 'Commission Envoi Mobile Zone'], true)) {
                    $walletCommission = WalletCommission::find(1);
                    $walletAdmin = WalletAdmin::find(1);
                    if ($walletCommission && $walletCommission->amount >= $gain_amount) {
                        $walletCommission->decrement('amount', $gain_amount);
                    }
                    if ($walletAdmin) {
                        $walletAdmin->increment('amount', $gain_amount);
                    }
                }

                if ($commissions == "Commission sur Paiements") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletPayment::class);
                } else if ($commissions == "Commission sur Transactions") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletTransaction::class);
                } else if ($commissions == "Commission sur Crédits") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletPhoneCredit::class);
                } else if ($commissions == "Commission sur International") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletInter::class);
                } else if ($commissions == "Commission sur Virements") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletBank::class);
                } else if ($commissions == "Commission sur Rechargements") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletDeposit::class);
                } else if ($commissions == "Commission sur Depots") {
                    $this->transactionAccount->getUpdateTransactionDepotRobusCommissionAmountNullTotal(WalletTransaction::class);
                } else if ($commissions == "Commission sur Retraits") {
                    $this->transactionAccount->getUpdateTransactionRetraitRobusCommissionAmountNullTotal(WalletTransaction::class);
                } else if ($commissions == "Commission sur Moneys") {
                    $this->transactionAccount->getUpdateTransactionMoneyCommissionAmountNullTotal(WalletTransaction::class);
                } else if ($commissions == "Commission sur Commande de carte") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(BankCard::class);
                } else if ($commissions == "Commission sur Push") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletPush::class);
                } else if ($commissions == "Commission sur Tresort Money") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletTresortMoney::class);
                } else if ($commissions == "Commission sur Djamo") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletDjamo::class);
                } else if ($commissions == "Commission sur Bank send") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletBankSend::class);
                } else if ($commissions == "Commission sur Xbet") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(WalletXbet::class);
                } else if ($commissions == "Commission Envoi Mobile Zone") {
                    $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(PixelMobileZoneTransfer::class);
                } else if ($commissions == "Commission Pixel Innov") {
                    $this->transactionAccount->getUpdatePixelInnovCommissionAmountNullTotal();
                } else {

                    return response()->json([
                        'success' => false,
                        'message' =>  "Il est essentiel de connaître le type de commission !",
                    ], 400);
                }
                $msg = 'Vous avez transferé vos commission sur votre compte';
                $msg_title = 'Transfert de la commission ';
                $check->notify(new UserNotification(['title' => $msg_title, 'message' => $msg]));

                if (robus()->email != null) {

                    notifyQuietly(fn () => Mail::to(robus()->email)->send(new UvSend('Vous avez transféré une commission de ' . $withRemonte->amount_with_draw . ' ' . robus()->wallet->currencie->code . ' le '
                        . $withRemonte->created_at  . ' Robus vous remercie')));
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Votre commission a été remonté avec success !! ' . $withRemonte->amount_with_draw . ' ' . robus()->wallet->currencie->code,
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur de récupération du montant de la commission !',
                ]);
            }
        } catch (\Exception $exception) {
            $message = __('message.is not Une erreur est survenue. Veuillez réessayer.');
            return json_message_response(false, $message, 333);
        }
    }


    /**
     * @CrossOrigin
     */
    public function dashboard_masters()
    {


        // Vérifier l'état de l'application
        $appStatusResult = $this->authService->appDispoMasterRobus(AppMasterStatus::class);

        if (!$appStatusResult['success']) {

            return response()->json($appStatusResult, 200);
        }


        $wallet_solde = Wallet::where('sid_user_id', robus()->id)->first();

        $dashboard_data['wallet_user'] = new WalletSingleCollection($wallet_solde);

        $walletTransaction = $this->transactionAccount->getUserTransactions(WalletTransaction::class, $wallet_solde, 'num_wallet');

        $walletReload = $this->transactionAccount->getUserTransactions(WalletReload::class, $wallet_solde, 'account_wallet');

        $walletRemonte = $this->transactionAccount->getUserRemonte(WithMerchant::class, $wallet_solde);

        $som_commissions = $this->transactionAccount->getTodayTransactionMasterAmountTotal(WalletTransaction::class) +  $this->transactionAccount->getTodayTransactionMasterAmountTotal(WalletPayment::class) +
            $this->transactionAccount->getTodayTransactionMasterAmountTotal(WalletBank::class) +  $this->transactionAccount->getTodayTransactionMasterAmountTotal(WalletPhoneCredit::class)
            + $this->transactionAccount->getTodayTransactionMasterAmountTotal(WalletDeposit::class) + $this->transactionAccount->getTodayTransactionMasterAmountTotal(BankCard::class) +
            $this->transactionAccount->getTodayTransactionMasterAmountTotal(WalletInter::class) +
            $this->transactionAccount->getTodayTransactionMasterAmountTotal(WalletXbet::class) +
            $this->transactionAccount->getTodayTransactionMasterAmountTotal(WalletWave::class);

        $dashboard_data['Réchargements'] = ReloadSingleCollection::collection($walletReload);
        $dashboard_data['Déchargements'] = TransactionSingleCollection::collection($walletTransaction);
        $dashboard_data['Commission remonté'] = RemonteSingleCollection::collection($walletRemonte);

        $is_master = robus()->is_master;

        return response()->json([
            'success' => $is_master ? true : false,
            'historicals' =>  $is_master ?  $dashboard_data : "Vous devez etre un MASTER pour avoir accees a son dashboard ",
            'som_commission' =>  $is_master ?   $som_commissions . ' ' . robus()->wallet->currencie->code : "Vous devez etre un MASTER pour avoir accees a son dashboard ",
        ], 200);
    }

    public function dashboard_comzones()
    {

        if (! robus()->is_com_zone) {
            return response()->json([
                'success' => false,
                'user_counters' => "Vous devez être un COM ZONE",
                'user_alls' => "Vous devez être un COM ZONE",
            ]);
        }

        $under_distributors =    $this->transactionAccount->getComZonesUser();
        // $companies = SidUser::where('com_zone_id', robus()->id)->whereIsCompany(true)->get();
        // $sousDistributeurs = SidUser::where('com_zone_id', robus()->id)->whereIsUnderDistributer(true)->get();
        // $masters = SidUser::where('com_zone_id', robus()->id)->whereIsMaster(true)->get();
        $userCounters = $this->transactionAccount->getComZoneUserCounters();

        return response()->json([
            'success' => true,
            'user_counters' => $userCounters,
            'user_alls' => new UnderCollection($under_distributors),
            // 'user_networks' => [
            //     'compagnies' => new UnderCollection($companies),
            //     'clients' => new UnderCollection($clients),
            //     'sous_distributeurs' => new UnderCollection($sousDistributeurs),
            //     'masters' => new UnderCollection($masters),
            // ],
        ]);
    }

    public function reseau_compagnies(Request $request)
    {

        if (! robus()->is_com_zone) {
            return response()->json([
                'success' => false,
                'user_counters' => "Vous devez être un COM ZONE",
                'user_alls' => "Vous devez être un COM ZONE",
            ]);
        }


        $clients = SidUser::where('com_zone_id', robus()->id)->whereIsCompany(true)->get();
        $clients = $this->withComZoneTransactionTotals($clients, $request);
        $userCounters = SidUser::where('com_zone_id', robus()->id)
            ->where('is_company', true)
            ->count();

        return response()->json([
            'success' => true,
            'user_counters' => $userCounters,
            'user_networks' => [
                'transactions_filters' => $this->comZoneNetworkTransactionFilters($request),
                'transactions_totals' => $this->networkUsersTransactionsTotals($clients),
                'sous_distributeurs' => new UnderCollection($clients),
            ],
        ]);
    }

    public function reseau_clients(Request $request)
    {

        if (! robus()->is_com_zone) {
            return response()->json([
                'success' => false,
                'user_counters' => "Vous devez être un COM ZONE",
                'user_alls' => "Vous devez être un COM ZONE",
            ]);
        }

        $clients = SidUser::where('com_zone_id', robus()->id)->whereIsCustumers(true)->get();
        $clients = $this->withComZoneTransactionTotals($clients, $request);
        $userCounters = SidUser::where('com_zone_id', robus()->id)
            ->where('is_custumers', true)->count();

        return response()->json([
            'success' => true,
            'user_counters' => $userCounters,
            'user_networks' => [
                'transactions_filters' => $this->comZoneNetworkTransactionFilters($request),
                'transactions_totals' => $this->networkUsersTransactionsTotals($clients),
                'sous_distributeurs' => new UnderCollection($clients),
            ],
        ]);
    }

    public function reseau_sous_distributeurs(Request $request)
    {

        if (! robus()->is_com_zone) {
            return response()->json([
                'success' => false,
                'user_counters' => "Vous devez être un COM ZONE",
                'user_alls' => "Vous devez être un COM ZONE",
            ]);
        }

        $sousDistributeurs = SidUser::where('com_zone_id', robus()->id)->whereIsUnderDistributer(true)->get();
        $sousDistributeurs = $this->withComZoneTransactionTotals($sousDistributeurs, $request);
        $userCounters = SidUser::where('com_zone_id', robus()->id)->where('is_under_distributer', true)->count();

        return response()->json([
            'success' => true,
            'user_counters' => $userCounters,
            'user_networks' => [
                'transactions_filters' => $this->comZoneNetworkTransactionFilters($request),
                'transactions_totals' => $this->networkUsersTransactionsTotals($sousDistributeurs),
                'sous_distributeurs' => new UnderCollection($sousDistributeurs),
            ],
        ]);
    }

    public function reseau_masters(Request $request)
    {

        if (! robus()->is_com_zone) {
            return response()->json([
                'success' => false,
                'user_counters' => "Vous devez être un COM ZONE",
                'user_alls' => "Vous devez être un COM ZONE",
            ]);
        }

        $masters = SidUser::where('com_zone_id', robus()->id)->whereIsMaster(true)->get();
        $masters = $this->withComZoneTransactionTotals($masters, $request);
        $userCounters = SidUser::where('com_zone_id', robus()->id)->where('is_master', true)->count();

        return response()->json([
            'success' => true,
            'user_counters' => $userCounters,
            'user_networks' => [
                'transactions_filters' => $this->comZoneNetworkTransactionFilters($request),
                'transactions_totals' => $this->networkUsersTransactionsTotals($masters),
                'sous_distributeurs' => new UnderCollection($masters),
            ],
        ]);
    }

    protected function withComZoneTransactionTotals($users, Request $request)
    {
        $dateRange = $this->resolveComZoneNetworkDateRange($request);
        $status = $request->get('status', 'SUCCESS');

        $users->loadMissing('wallet');

        $walletIds = $users
            ->pluck('wallet.id')
            ->filter()
            ->values();

        $statsByServiceAndWallet = [];
        $detailsByServiceAndWallet = [];

        foreach ($this->comZoneTransactionModels as $service => $model) {
            $statsByServiceAndWallet[$service] = $walletIds->isEmpty()
                ? collect()
                : $this->transactionAggregatesByWallet($model, $walletIds, $dateRange['start'], $dateRange['end'], $status);
            $detailsByServiceAndWallet[$service] = $walletIds->isEmpty()
                ? collect()
                : $this->transactionDetailsByWallet($model, $walletIds, $dateRange['start'], $dateRange['end'], $status);
        }

        return $users->map(function (SidUser $user) use ($statsByServiceAndWallet, $detailsByServiceAndWallet) {
            $walletId = optional($user->wallet)->id;
            $transactionsByType = [];
            $transactionsDetailsByType = [];
            $totalCount = 0;
            $totalAmount = 0;

            foreach ($this->comZoneTransactionModels as $service => $model) {
                $stats = $walletId ? ($statsByServiceAndWallet[$service]->get($walletId) ?? null) : null;
                $count = $stats ? (int) $stats->transactions_count : 0;
                $amount = $stats ? (float) $stats->transactions_amount : 0;

                $transactionsByType[$service] = [
                    'label' => $this->comZoneTransactionLabels[$service] ?? $service,
                    'count' => $count,
                    'amount' => $amount,
                ];
                $transactionsDetailsByType[$service] = [
                    'label' => $this->comZoneTransactionLabels[$service] ?? $service,
                    'transactions' => $walletId
                        ? ($detailsByServiceAndWallet[$service]->get($walletId, collect())->values()->all())
                        : [],
                ];

                $totalCount += $count;
                $totalAmount += $amount;
            }

            $user->setAttribute('transactions_by_type', $transactionsByType);
            $user->setAttribute('transactions_details_by_type', $transactionsDetailsByType);
            $user->setAttribute('transactions_total', [
                'count' => $totalCount,
                'amount' => $totalAmount,
            ]);

            return $user;
        });
    }

    protected function resolveComZoneNetworkDateRange(Request $request): array
    {
        $date = $request->get('date');
        $startDate = $request->get('start_date', $request->get('from'));
        $endDate = $request->get('end_date', $request->get('to'));

        if ($date) {
            $baseDate = Carbon::parse($date);

            return [
                'start' => $baseDate->copy()->startOfDay(),
                'end' => $baseDate->copy()->endOfDay(),
            ];
        }

        if ($startDate || $endDate) {
            $start = $startDate ? Carbon::parse($startDate)->startOfDay() : Carbon::now()->startOfDay();
            $end = $endDate ? Carbon::parse($endDate)->endOfDay() : Carbon::now()->endOfDay();

            if ($start->greaterThan($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            return [
                'start' => $start,
                'end' => $end,
            ];
        }

        return [
            'start' => null,
            'end' => null,
        ];
    }

    protected function comZoneNetworkTransactionFilters(Request $request): array
    {
        $dateRange = $this->resolveComZoneNetworkDateRange($request);

        return [
            'status' => $request->get('status', 'SUCCESS'),
            'date' => $request->get('date'),
            'start_date' => $request->get('start_date', $request->get('from')),
            'end_date' => $request->get('end_date', $request->get('to')),
            'resolved_start_date' => $dateRange['start'] ? $dateRange['start']->toDateTimeString() : null,
            'resolved_end_date' => $dateRange['end'] ? $dateRange['end']->toDateTimeString() : null,
        ];
    }

    protected function transactionAggregatesByWallet(string $model, $walletIds, ?Carbon $start, ?Carbon $end, ?string $status)
    {
        $query = $model::whereIn('wallet_id', $walletIds);

        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }

        if ($status) {
            $query->where('status', $status);
        }

        return $query
            ->selectRaw('wallet_id, COUNT(*) as transactions_count, COALESCE(SUM(amount), 0) as transactions_amount')
            ->groupBy('wallet_id')
            ->get()
            ->keyBy('wallet_id');
    }

    protected function transactionDetailsByWallet(string $model, $walletIds, ?Carbon $start, ?Carbon $end, ?string $status)
    {
        $query = $model::whereIn('wallet_id', $walletIds)
            ->orderBy('created_at', 'desc');

        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if (method_exists($model, 'provider')) {
            $query->with('provider');
        }

        return $query
            ->get()
            ->map(function ($transaction) {
                return $this->formatComZoneNetworkTransaction($transaction);
            })
            ->groupBy('wallet_id');
    }

    protected function formatComZoneNetworkTransaction($transaction): array
    {
        $provider = $transaction->provider ?? null;
        $createdAt = $transaction->created_at;

        return [
            'id' => $transaction->id,
            'wallet_id' => $transaction->wallet_id,
            'amount' => (float) ($transaction->amount ?? 0),
            'status' => $transaction->status,
            'description' => $transaction->description,
            'reference' => $transaction->transaction_id ?? $transaction->reference ?? null,
            'type_transaction' => $transaction->type_transaction ?? null,
            'choose_transaction' => $transaction->choose_transaction ?? null,
            'choose_type_transaction' => $transaction->choose_type_transaction ?? null,
            'created_at' => $createdAt instanceof Carbon ? $createdAt->toDateTimeString() : $createdAt,
            'provider' => $provider ? [
                'id' => $provider->id,
                'name' => $provider->name,
            ] : null,
        ];
    }

    protected function networkUsersTransactionsTotals($users): array
    {
        return [
            'transactions_count' => $users->sum(function (SidUser $user) {
                return $user->transactions_total['count'] ?? 0;
            }),
            'transactions_amount' => $users->sum(function (SidUser $user) {
                return $user->transactions_total['amount'] ?? 0;
            }),
        ];
    }
    /**
     * @OA\GET(
     *      path="/user/info",
     *      tags={"Dashbord"},
     *      summary="Info User",
     *      description="Les informatiosn sur le client",
     * @OA\Response(
     *          response=200,
     *          description="success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="number", example=1),
     *              @OA\Property(property="Wallet_id", type="string", example="CIERDSD5"),
     *              @OA\Property(property="amount", type="float", example="0"),
     *              @OA\Property(property="status", type="boolean", example="true"),
     *              @OA\Property(property="Wallets", type="password", example="password"),
     *              @OA\Property(property="created_at", type="string", example="2022-08-11T09:25:53.000000Z")
     *          )
     *     ),
     *  @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                 @OA\Property(
     *                      type="object",
     *                      @OA\Property(
     *                          property="Wallet",
     *                          type="string"
     *                      ),
     *                      @OA\Property(
     *                          property="amount",
     *                          type="float"
     *                      ),
     *                      @OA\Property(
     *                          property="Status",
     *                          type="boolean"
     *                      ),
     *                    @OA\Property(
     *                          property="Wallets",
     *                          type="float"
     *                      ),
     *                 ),
     *                 example={
     *                     "Wallet":"CIERDSD5",
     *                     "Amount":"0",
     *                     "Status": "true",
     *                     "Wallets": "Differentes transactions of user",
     *                }
     *             )
     *         )
     *      ),
     *   @OA\Response(
     *          response=333,
     *          description="Code does not match."
     *      ),
     * @OA\Response(
     *      response=433,
     *      description="Bad Request"
     *   ),
     * @OA\Response(
     *      response=404,
     *      description="not found"
     *   ),
     * 
     *  ),
     */
    public function info()
    {
        $user = SidUser::find(robus()->id);

        return response()->json([
            'success' => true,
            'user' => new UserSingleCollection($user)
        ]);
    }

    public function info_masters()
    {
        $user = SidUser::find(robus()->id);

        return response()->json([
            'success' => true,
            'user' => new UserSingleCollection($user)
        ]);
    }

    /**
     * @OA\POST(
     *      path="/user/info/update",
     *      tags={"Dashbord"},
     *      summary="Update Info user",
     *      description="Mettre a jour les informations du client",
     * @OA\Response(
     *          response=200,
     *          description="success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="number", example=1),
     *              @OA\Property(property="firstname", type="string", example="Sabdy"),
     *              @OA\Property(property="lastname", type="string", example="devops"),
     *              @OA\Property(property="phone", type="number", example="0506469637"),
     *              @OA\Property(property="email", type="string", example="sabdydev@gmail.com"),
     *               @OA\Property(property="image", type="string", example="src/demane/demo/saby.jpeg"),
     *              @OA\Property(property="update_at", type="string", example="2022-08-11T09:25:53.000000Z")
     *          )
     *     ),
     *  @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                 @OA\Property(
     *                      type="object",
     *                      @OA\Property(
     *                          property="Firstname",
     *                          type="string"
     *                      ),
     *                      @OA\Property(
     *                          property="Lastname",
     *                          type="string"
     *                      ),
     *                      @OA\Property(
     *                          property="Phone",
     *                          type="number"
     *                      ),
     *                    @OA\Property(
     *                          property="email",
     *                          type="string"
     *                      ),
     *                 ),
     *                 example={
     *                     "Firstname":"Sabdy",
     *                     "Lastname":"Devops",
     *                     "Phone": "050646963728",
     *                     "email": "sabdydev@gmail.com",
     *                     "image": "src/demane/demo/saby.jpeg",
     *                }
     *             )
     *         )
     *      ),
     *   @OA\Response(
     *          response=333,
     *          description="Code does not match."
     *      ),
     * @OA\Response(
     *      response=433,
     *      description="Bad Request"
     *   ),
     * @OA\Response(
     *      response=404,
     *      description="not found"
     *   ),
     * 
     *  ),
     */
    public function updateInfo(Request $request)
    {

        $user = SidUser::find(robus()->id);

        $file_front = $request->file('image');

        if ($file_front) {

            $destination_path = public_path('profil_images/' . Auth::user()->firstname . '/');
            $front_file = date('YmdHis') . "." . $file_front->getClientOriginalExtension();
            $file_front->move($destination_path, $front_file);

            $user->update([
                'image' => env('APP_URL') . "/public/profil_images/" . Auth::user()->firstname . "/$front_file",
            ]);
        }


        // ancient countries    

        if ($error = $this->applyProfileChanges($user, $request)) {
            return $error;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Les informations de profil ont été mises à jour avec succès',
            'user' => new UserSingleCollection($user)
        ], 200);
    }

    /**
     * Met à jour nom/prénom (seulement s'ils sont fournis) et, si un nouveau mot de passe est
     * fourni, le change en exigeant l'ancien (ou le code de réinitialisation forget_password).
     *
     * Avant l'incident du 2026-12-18, chaque appel réécrivait le mot de passe sans aucune
     * vérification (les deux branches faisaient la même mise à jour) et vidait le nom/prénom
     * quand ils étaient absents.
     *
     * @return \Illuminate\Http\JsonResponse|null  réponse d'erreur, ou null si tout est valide
     */
    private function applyProfileChanges(SidUser $user, Request $request)
    {
        $names = [];
        foreach (['firstname', 'lastname'] as $field) {
            if ($request->filled($field)) {
                $names[$field] = $request->input($field);
            }
        }
        if ($names) {
            $user->update($names);
        }

        if (!$request->filled('password')) {
            return null;
        }

        $old = (string) $request->input('currency_password', '');
        $new = (string) $request->input('password');

        // Réinitialisation : le code reçu (forget_password) tient lieu d'ancien mot de passe
        if (!empty($user->forget_password) && \App\Support\Otp::matches($user->forget_password, $old)) {
            $user->update([
                'forget_password' => null,
                'password' => Hash::make($new),
            ]);

            return null;
        }

        // Changement normal : l'ancien mot de passe est obligatoire s'il en existe un
        if (!empty($user->password) && ($old === '' || !Hash::check($old, $user->password))) {
            return response()->json([
                'success' => false,
                'message' => 'Ancien code incorrect.',
            ], 422);
        }

        $user->update(['password' => Hash::make($new)]);

        return null;
    }

    public function update_masters(Request $request)
    {

        $user = SidUser::find(robus()->id);

        $file_front = $request->file('image');

        if ($file_front) {

            $destination_path = public_path('profil_images/' . Auth::user()->firstname . '/');
            $front_file = date('YmdHis') . "." . $file_front->getClientOriginalExtension();
            $file_front->move($destination_path, $front_file);

            $user->update([
                'image' => env('APP_URL') . "/public/profil_images/" . Auth::user()->firstname . "/$front_file",
            ]);
        }


        // ancient countries    

        if ($error = $this->applyProfileChanges($user, $request)) {
            return $error;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Les informations de profil ont été mises à jour avec succès',
            'user' => new UserSingleCollection($user)
        ], 200);
    }

    /**
     * @OA\POST(
     *      path="/user/info/active_compte",
     *      tags={"Dashbord"},
     *      summary="Active your compte",
     *      description="Charger les documents pour la verification du compte",
     * @OA\Response(
     *          response=200,
     *          description="success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="number", example=1),
     *              @OA\Property(property="front", type="file" ,example="src/demane/demo/saby.jpeg"),
     *              @OA\Property(property="back", type="file", example="src/demane/demo/saby.jpeg"),
     *              @OA\Property(property="update_at", type="string", example="2022-08-11T09:25:53.000000Z")
     *          )
     *     ),
     *  @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="application/json",
     *             @OA\Schema(
     *                 @OA\Property(
     *                      type="object",
     *                      @OA\Property(
     *                          property="Image front",
     *                          type="file"
     *                      ),
     *                      @OA\Property(
     *                          property="Image Back",
     *                          type="file"
     *                      ),
     *                 ),
     *                 example={
     *                     "front": "src/sabdy/front_saby.jpeg",
     *                     "back": "src/sabdy/back_saby.jpeg",
     *                }
     *             )
     *         )
     *      ),
     *   @OA\Response(
     *          response=333,
     *          description="Code does not match."
     *      ),
     * @OA\Response(
     *      response=433,
     *      description="Bad Request"
     *   ),
     * @OA\Response(
     *      response=404,
     *      description="not found"
     *   ),
     * 
     *  ),
     */
    public function updload_identity(Request $request)
    {
        $user = SidUser::find(robus()->id);

        //  Image docs
        $file_image = $request->file('selfie');
        //  Front docs
        $file_front = $request->file('front');
        // Back Image
        $file_back = $request->file('back');

        if (isset($file_image) && !empty($file_image) && isset($file_front) && !empty($file_front) && isset($file_back) && !empty($file_back)) {

            $destination_path = public_path('validated_accounts/' . Auth::user()->firstname . '/');
            $front_file = 'selfie_' . date('YmdHis') . "." . $file_image->getClientOriginalExtension();
            $front_front = 'face_' . date('YmdHis') . "." . $file_front->getClientOriginalExtension();
            $back_file = 'arriere_' . date('YmdHis') . "." . $file_back->getClientOriginalExtension();
            $file_back->move($destination_path, $back_file);
            $file_front->move($destination_path, $front_front);
            $file_image->move($destination_path, $front_file);
            Kyc::updateOrCreate(
                [
                    'sid_user_id' => $user->id,
                    'company_id'  =>  $user->company->id
                ],
                [
                    'motif' => 'Validation de compte',
                    'image' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$front_file",
                    'screen' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$front_front",
                    'screen_back' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$back_file",
                    'sid_user_id' => $user->id,
                    'status' => false,
                    'company_id'  =>  $user->company->id
                ]
            );
        } else if (isset($file_front) && !empty($file_front) && isset($file_back) && !empty($file_back) && empty($file_image)) {
            $destination_path = public_path('validated_accounts/' . Auth::user()->firstname . '/');
            $front_file = 'face_' . date('YmdHis') . "." . $file_front->getClientOriginalExtension();
            $back_file = 'arriere_' . date('YmdHis') . "." . $file_back->getClientOriginalExtension();
            $file_back->move($destination_path, $back_file);
            $file_front->move($destination_path, $front_file);
            Kyc::updateOrCreate(
                [
                    'sid_user_id' => $user->id,
                    'company_id'  =>  $user->company->id
                ],
                [
                    'motif' => 'Validation de compte',
                    'screen' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$front_file",
                    'screen_back' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$back_file",
                    'sid_user_id' => $user->id,
                    'status' => false,
                    'company_id'  =>  $user->company->id
                ]
            );
        } else {
            $destination_path = public_path('validated_accounts/' . Auth::user()->firstname . '/');
            $front_file = 'selfie_' . date('YmdHis') . "." . $file_image->getClientOriginalExtension();
            $file_image->move($destination_path, $front_file);
            Kyc::updateOrCreate(
                [
                    'sid_user_id' => $user->id,
                    'company_id'  =>  $user->company->id
                ],
                [
                    'motif' => 'Validation de compte',
                    'image' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$front_file",
                    'sid_user_id' => $user->id,
                    'status' => false,
                    'company_id'  =>  $user->company->id
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Les informations de profil ont été mises à jour avec succès',
            'user' => new UserSingleCollection($user)
        ], 200);
    }

    public function updload_identity_masters(Request $request)
    {
        $user = SidUser::find(robus()->id);

        //  Image docs
        $file_image = $request->file('selfie');
        //  Front docs
        $file_front = $request->file('front');
        // Back Image
        $file_back = $request->file('back');

        if (isset($file_image) && !empty($file_image) && isset($file_front) && !empty($file_front) && isset($file_back) && !empty($file_back)) {

            $destination_path = public_path('validated_accounts/' . Auth::user()->firstname . '/');
            $front_file = 'selfie_' . date('YmdHis') . "." . $file_image->getClientOriginalExtension();
            $front_front = 'face_' . date('YmdHis') . "." . $file_front->getClientOriginalExtension();
            $back_file = 'arriere_' . date('YmdHis') . "." . $file_back->getClientOriginalExtension();
            $file_back->move($destination_path, $back_file);
            $file_front->move($destination_path, $front_front);
            $file_image->move($destination_path, $front_file);
            Kyc::updateOrCreate(
                [
                    'sid_user_id' => $user->id,
                    'company_id'  =>  $user->company->id
                ],
                [
                    'motif' => 'Validation de compte',
                    'image' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$front_file",
                    'screen' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$front_front",
                    'screen_back' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$back_file",
                    'sid_user_id' => $user->id,
                    'status' => false,
                    'company_id'  =>  $user->company->id
                ]
            );
        } else if (isset($file_front) && !empty($file_front) && isset($file_back) && !empty($file_back) && empty($file_image)) {
            $destination_path = public_path('validated_accounts/' . Auth::user()->firstname . '/');
            $front_file = 'face_' . date('YmdHis') . "." . $file_front->getClientOriginalExtension();
            $back_file = 'arriere_' . date('YmdHis') . "." . $file_back->getClientOriginalExtension();
            $file_back->move($destination_path, $back_file);
            $file_front->move($destination_path, $front_file);
            Kyc::updateOrCreate(
                [
                    'sid_user_id' => $user->id,
                    'company_id'  =>  $user->company->id
                ],
                [
                    'motif' => 'Validation de compte',
                    'screen' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$front_file",
                    'screen_back' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$back_file",
                    'sid_user_id' => $user->id,
                    'status' => false,
                    'company_id'  =>  $user->company->id
                ]
            );
        } else {
            $destination_path = public_path('validated_accounts/' . Auth::user()->firstname . '/');
            $front_file = 'selfie_' . date('YmdHis') . "." . $file_image->getClientOriginalExtension();
            $file_image->move($destination_path, $front_file);
            Kyc::updateOrCreate(
                [
                    'sid_user_id' => $user->id,
                    'company_id'  =>  $user->company->id
                ],
                [
                    'motif' => 'Validation de compte',
                    'image' => env('APP_URL') . "/public/validated_accounts/" . Auth::user()->firstname . "/$front_file",
                    'sid_user_id' => $user->id,
                    'status' => false,
                    'company_id'  =>  $user->company->id
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Les informations de profil ont été mises à jour avec succès',
            'user' => new UserSingleCollection($user)
        ], 200);
    }

    // View liste of commission User
    public function kyc()
    {
        $user = SidUser::find(robus()->id);

        $kyc = Kyc::where('sid_user_id', $user->id)->first();

        return response()->json([
            'success' => true,
            'user' => $kyc
        ]);
    }

    public function kyc_masters()
    {
        $user = SidUser::find(robus()->id);

        $kyc = Kyc::where('sid_user_id', $user->id)->first();

        return response()->json([
            'success' => true,
            'user' => $kyc
        ]);
    }

    // ACOUNT Transaction Historique Distributer
    public function historical_distributer()
    {

        return response()->json([
            'success' => true,
            'sum_transaction_days' =>
            $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletBank::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletDeposit::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletPayment::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(BankCard::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletPhoneCredit::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletTransaction::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletReload::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletInter::class)   +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletXbet::class) +

                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletBankSend::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletPush::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletDjamo::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletTresortMoney::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletVersement::class) +

                $this->transactionAccount->getWalletTransactionDaysAccountGainUser(WalletWave::class),
        ], 200);
    }

    public function historical_integrate()
    {

        return response()->json([
            'success' => true,
            'sum_transaction_days' =>
            $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletBank::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletDeposit::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletPayment::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(BankCard::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletPhoneCredit::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletTransaction::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletReload::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletInter::class)   +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletXbet::class) +

                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletBankSend::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletPush::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletDjamo::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletTresortMoney::class) +
                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletVersement::class) +

                $this->transactionAccount->getWalletTransactionDaysAccountGainIntegrate(WalletWave::class),
        ], 200);
    }



    public function historical_distributer_master()
    {
        return response()->json([
            'success' => true,
            'sum_transaction_days' =>
            $this->transactionAccount->getTodayTransactionGainTotal(WalletBank::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletDeposit::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletPayment::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(BankCard::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletPhoneCredit::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletTransaction::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletReload::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletInter::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletXbet::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletBankSend::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletPush::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletDjamo::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletTresortMoney::class) +
                $this->transactionAccount->getTodayTransactionGainTotal(WalletVersement::class) +

                $this->transactionAccount->getTodayTransactionGainTotal(WalletWave::class),
        ], 200);
    }


    public function historical_distributer_evolution()
    {


        return response()->json([
            'success' => true,

            'success_transaction_days' =>   $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletBank::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletDeposit::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPayment::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(BankCard::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPhoneCredit::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletTransaction::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletReload::class, 'SUCCESS') +
                // New transactions
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletBankSend::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPush::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletTresortMoney::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletVersement::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletDjamo::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletXbet::class, 'SUCCESS') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletInter::class, 'SUCCESS'),

            'error_transaction_days' =>   $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletBank::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletDeposit::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPayment::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(BankCard::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPhoneCredit::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletTransaction::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletReload::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletXbet::class, 'ERROR') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletBankSend::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPush::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletTresortMoney::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletVersement::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletDjamo::class, 'ERROR') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletInter::class, 'ERROR'),

            'pendding_transaction_days' =>   $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletBank::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletDeposit::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPayment::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(BankCard::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPhoneCredit::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletTransaction::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletReload::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletXbet::class, 'PENDING') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletBankSend::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletPush::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletTresortMoney::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletVersement::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletDjamo::class, 'PENDING') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusUser(WalletInter::class, 'PENDING'),

        ], 200);
    }

    public function historical_distributer_evolution_integrate()
    {


        return response()->json([
            'success' => true,

            'success_transaction_days' =>   $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletBank::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletDeposit::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPayment::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(BankCard::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPhoneCredit::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletTransaction::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletReload::class, 'SUCCESS') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletBankSend::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletXbet::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPush::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletTresortMoney::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletVersement::class, 'SUCCESS') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletDjamo::class, 'SUCCESS') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletInter::class, 'SUCCESS'),

            'error_transaction_days' =>   $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletBank::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletDeposit::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPayment::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(BankCard::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPhoneCredit::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletTransaction::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletReload::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletXbet::class, 'ERROR') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletBankSend::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPush::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletTresortMoney::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletVersement::class, 'ERROR') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletDjamo::class, 'ERROR') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletInter::class, 'ERROR'),

            'pendding_transaction_days' =>   $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletBank::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletDeposit::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPayment::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(BankCard::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPhoneCredit::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletTransaction::class, 'PENDING') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletXbet::class, 'PENDING') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletBankSend::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletPush::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletTresortMoney::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletVersement::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletDjamo::class, 'PENDING') +

                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletReload::class, 'PENDING') +
                $this->transactionAccount->getWalletTransactionDaysAccountStatusIntegrate(WalletInter::class, 'PENDING'),

        ], 200);
    }

    public function historical_distributer_evolution_master()
    {


        return response()->json([
            'success' => true,

            'success_transaction_days' =>   $this->transactionAccount->getTransactionMasterCount(WalletBank::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletDeposit::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletPayment::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(BankCard::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletPhoneCredit::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletTransaction::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletDjamo::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletVersement::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletTresortMoney::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletPush::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletBankSend::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletXbet::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletReload::class, 'SUCCESS') +
                $this->transactionAccount->getTransactionMasterCount(WalletInter::class, 'SUCCESS'),

            'error_transaction_days' =>   $this->transactionAccount->getTransactionMasterCount(WalletBank::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletDeposit::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletPayment::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(BankCard::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletPhoneCredit::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletTransaction::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletXbet::class, 'ERROR') +

                $this->transactionAccount->getTransactionMasterCount(WalletDjamo::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletVersement::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletTresortMoney::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletPush::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletBankSend::class, 'ERROR') +

                $this->transactionAccount->getTransactionMasterCount(WalletReload::class, 'ERROR') +
                $this->transactionAccount->getTransactionMasterCount(WalletInter::class, 'ERROR'),

            'pendding_transaction_days' =>   $this->transactionAccount->getTransactionMasterCount(WalletBank::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletDeposit::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletPayment::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(BankCard::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletPhoneCredit::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletTransaction::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletXbet::class, 'PENDING') +

                $this->transactionAccount->getTransactionMasterCount(WalletDjamo::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletVersement::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletTresortMoney::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletPush::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletBankSend::class, 'PENDING') +

                $this->transactionAccount->getTransactionMasterCount(WalletReload::class, 'PENDING') +
                $this->transactionAccount->getTransactionMasterCount(WalletInter::class, 'PENDING'),

        ], 200);
    }

    public function historical_month_distributer_master()
    {

        $som_commission_month =
            $this->transactionAccount->getMonthTransactionGain(WalletBank::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletDeposit::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletPayment::class) +
            $this->transactionAccount->getMonthTransactionGain(BankCard::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletPhoneCredit::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletTransaction::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletReload::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletDjamo::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletVersement::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletTresortMoney::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletPush::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletXbet::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletBankSend::class) +
            $this->transactionAccount->getMonthTransactionGain(WalletInter::class);

        return response()->json([
            'success' => true,
            'sum_transaction_month' =>
            $this->transactionAccount->getTransactionMasterMonthCount(WalletBank::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletDeposit::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletPayment::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(BankCard::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletPhoneCredit::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletTransaction::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletReload::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletXbet::class) +

                $this->transactionAccount->getTransactionMasterMonthCount(WalletDjamo::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletVersement::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletTresortMoney::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletPush::class) +
                $this->transactionAccount->getTransactionMasterMonthCount(WalletBankSend::class) +

                $this->transactionAccount->getTransactionMasterMonthCount(WalletInter::class),
            'som_commission' =>  $som_commission_month . ' ' . robus()->wallet->currencie->code,
        ], 200);
    }

    public function drawal_commissions()
    {

        try {



            $wallet_user = Auth::guard('api')->user();

            $som_commissions = $this->transactionAccount->getWalletSumGainUser(WalletTransaction::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletPayment::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletBank::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletPhoneCredit::class)
                + $this->transactionAccount->getWalletSumGainUser(WalletDeposit::class) +
                $this->transactionAccount->getWalletSumGainUser(BankCard::class) +

                $this->transactionAccount->getWalletSumGainUser(WalletDjamo::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletVersement::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletTresortMoney::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletPush::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletBankSend::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletXbet::class) +
                $this->transactionAccount->getWalletSumGainUser(WalletInter::class);

            // Mobile Zone + Pixel Innov : le compte SD TOTAL a déjà été débité de la part du
            // sous-distributeur à l'opération, on ne le débite pas une 2e fois ci-dessous.
            $pixelCommissions = $this->transactionAccount->getWalletSumGainUser(PixelMobileZoneTransfer::class)
                + $this->transactionAccount->getTodayPixelInnovCommissionAmountTotal();
            $som_commissions += $pixelCommissions;

            if ($som_commissions == 0) {
                return response()->json([
                    'success' => false,
                    'message' => ('Votre somme de commission est nul .')
                ]);
            } else {


                $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletTransaction::class);
                $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletPayment::class);
                $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletBank::class);
                $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletPhoneCredit::class);
                $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletDeposit::class);
                $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(BankCard::class);

                $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletDjamo::class) +
                    $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletXbet::class) +
                    $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletVersement::class) +
                    $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletTresortMoney::class) +
                    $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletPush::class) +
                    $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletBankSend::class) +

                    $this->transactionAccount->getUpdateTransactionCommissionCreatedAmountNullTotal(WalletInter::class);

                $this->transactionAccount->getUpdateTransactionCommissionAmountNullTotal(PixelMobileZoneTransfer::class);
                $this->transactionAccount->getUpdatePixelInnovCommissionAmountNullTotal();

                $amount_solde = (float)robus()->wallet->amount + (float)$som_commissions;

                $rt = rand(40, 5000) * time();
                $tr = str_shuffle('123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ');
                $transactionCode = sprintf('%0.9s', str_shuffle($rt . $tr));

                $valeur_received = WithMerchant::create([
                    'amount_with_draw' =>    $som_commissions,
                    'balance_before' =>   (float)robus()->wallet->amount,
                    'sid_user_id' =>   $wallet_user->id,
                    'amount_solde' =>   $amount_solde,
                    'ref' => 'RB_' . 'ROBUS' . '_' . $transactionCode,
                    'type_transaction' =>  "COMMISSION",
                    'status' =>  "SUCCESS",
                    'date_removed' => Carbon::now(),
                ]);

                $wallet_user->wallet->update([
                    'reload_by' => Auth::guard('api')->user()->firstname . ' ' . Auth::guard('api')->user()->lastname,
                    'sid_user_relod' => Auth::guard('api')->user()->id,
                    'amount' => DB::raw('amount+'  .  $valeur_received->amount_with_draw),

                ]);

                // Débit du compte des commissions total et versement admin
                $walletCommission = WalletCommission::find(1);
                $walletAdmin = WalletAdmin::find(1);
                $som_pool = $som_commissions - $pixelCommissions;
                if ($som_pool > 0) {
                    if ($walletCommission && $walletCommission->amount >= $som_pool) {
                        $walletCommission->decrement('amount', $som_pool);
                    }
                    if ($walletAdmin) {
                        $walletAdmin->increment('amount', $som_pool);
                    }
                }

                $msg = 'Vous avez transferé vos commission sur votre compte';
                $msg_title = 'Demande de virement';

                $wallet_user->notify(new UserNotification([
                    'title' => $msg_title,
                    'message' => $msg,
                ]));

                if ($wallet_user->country->code == "CI") {

                    $message = 'Vous avez transféré une commission de ' . formatDisplayAmount($valeur_received->amount_with_draw) . ' ' . $wallet_user->wallet->currencie->code . ' le '
                        . $valeur_received->created_at  . '. ROBUS vous remercie.';

                    $encode = substr(Auth::guard('api')->user()->phone,  -10);

                    sendSmsWithFallback("225$encode", $message, 'FIXIT', "20|OCxFaENhPjLssgD7GpVWLyDVbRNBrKAsQfjeW67i41f1b7af");
                } else {


                    if ($wallet_user->email != null) {

                        notifyQuietly(fn () => Mail::to($wallet_user->email)->send(new UvSend('Vous avez transféré une commission de ' . $valeur_received->amount_with_draw . ' ' . $wallet_user->wallet->currencie->code . ' le '
                            . $valeur_received->created_at  . ' Robus vous remercie')));
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => ('Votre transfert de commission est effectué avec succès.')
                ]);
            }
        } catch (\Exception $exception) {
            return response()->json([
                'success' => true,
                'message' => ('Erreur de transfert des commissions.')
            ]);
        }
    }


    public function historical_month_distributer()
    {

        $som_commission_month =
            $this->transactionAccount->getMonthTransactionGainUser(WalletBank::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletDeposit::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletPayment::class) +
            $this->transactionAccount->getMonthTransactionGainUser(BankCard::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletPhoneCredit::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletTransaction::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletReload::class) +

            $this->transactionAccount->getMonthTransactionGainUser(WalletBankSend::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletPush::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletXbet::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletDjamo::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletTresortMoney::class) +
            $this->transactionAccount->getMonthTransactionGainUser(WalletVersement::class) +
            // Mobile Zone (Pixel Innov Cash In est déjà compté dans WalletReload)
            $this->transactionAccount->getMonthTransactionGainUser(PixelMobileZoneTransfer::class) +

            $this->transactionAccount->getMonthTransactionGainUser(WalletInter::class);

        return response()->json([
            'success' => true,
            'sum_transaction_month' =>
            $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletBank::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletDeposit::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletPayment::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(BankCard::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletPhoneCredit::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletTransaction::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletReload::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletBankSend::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletPush::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletDjamo::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletXbet::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletTresortMoney::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletVersement::class) +

                $this->transactionAccount->getWalletTransactionMonthAccountStatusUser(WalletInter::class),
            'som_commission' =>  $som_commission_month . ' ' . robus()->wallet->currencie->code,
        ], 200);
    }

    public function historical_month_integrate()
    {

        $som_commission_month =
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletBank::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletDeposit::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletPayment::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(BankCard::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletPhoneCredit::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletTransaction::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletReload::class) +

            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletBankSend::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletXbet::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletPush::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletDjamo::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletTresortMoney::class) +
            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletVersement::class) +

            $this->transactionAccount->getMonthTransactionGainIntegrate(WalletInter::class);

        return response()->json([
            'success' => true,
            'sum_transaction_month' =>
            $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletBank::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletDeposit::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletPayment::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(BankCard::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletPhoneCredit::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletTransaction::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletReload::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletXbet::class) +

                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletBankSend::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletPush::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletDjamo::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletTresortMoney::class) +
                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletVersement::class) +

                $this->transactionAccount->getWalletTransactionMonthAccountStatusIntegrate(WalletInter::class),
            'som_commission' =>  $som_commission_month . ' ' . robus()->wallet->currencie->code,
        ], 200);
    }


    public function historical_year_distributer_master()
    {


        $som_commission_year =
            $this->transactionAccount->getYearTransactionGainUser(WalletBank::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletDeposit::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletPayment::class) +
            $this->transactionAccount->getYearTransactionGainUser(BankCard::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletPhoneCredit::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletTransaction::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletReload::class) +

            $this->transactionAccount->getYearTransactionGainUser(WalletBankSend::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletPush::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletDjamo::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletXbet::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletTresortMoney::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletVersement::class) +

            $this->transactionAccount->getYearTransactionGainUser(WalletInter::class);

        return response()->json([
            'success' => true,
            'bank_transaction_month' =>    $this->transactionAccount->getYearTransactionSingleGainUser(WalletBank::class),
            'deposit_transaction_month' => $this->transactionAccount->getYearTransactionSingleGainUser(WalletDeposit::class),
            'payment_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainUser(WalletPayment::class),
            'reload_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainUser(WalletReload::class),
            'transaction_transaction_month' => $this->transactionAccount->getYearTransactionSingleGainUser(WalletTransaction::class),
            'inter_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainUser(WalletInter::class),
            'phonecredit_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletPhoneCredit::class),

            'bank_send_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletBankSend::class),
            'push_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletPush::class),
            'xbet_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletXbet::class),
            'djamo_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletDjamo::class),
            'tresort_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletTresortMoney::class),
            'versment_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletVersement::class),

            'som_commission' =>  $som_commission_year . ' ' . robus()->wallet->currencie->code,
        ], 200);
    }

    public function historical_year_distributer()
    {


        $som_commission_year =
            $this->transactionAccount->getYearTransactionGainUser(WalletBank::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletDeposit::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletPayment::class) +
            $this->transactionAccount->getYearTransactionGainUser(BankCard::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletPhoneCredit::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletTransaction::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletReload::class) +

            $this->transactionAccount->getYearTransactionGainUser(WalletBankSend::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletPush::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletXbet::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletDjamo::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletTresortMoney::class) +
            $this->transactionAccount->getYearTransactionGainUser(WalletVersement::class) +


            $this->transactionAccount->getYearTransactionGainUser(WalletInter::class);

        return response()->json([
            'success' => true,

            'bank_transaction_month' =>    $this->transactionAccount->getYearTransactionSingleGainUser(WalletBank::class),
            'deposit_transaction_month' => $this->transactionAccount->getYearTransactionSingleGainUser(WalletDeposit::class),
            'payment_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainUser(WalletPayment::class),
            'reload_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainUser(WalletReload::class),
            'transaction_transaction_month' => $this->transactionAccount->getYearTransactionSingleGainUser(WalletTransaction::class),
            'inter_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainUser(WalletInter::class),
            'phonecredit_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletPhoneCredit::class),

            'bank_send_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletBankSend::class),
            'push_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletPush::class),
            'xbet_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletXbet::class),
            'djamo_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletDjamo::class),
            'tresort_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletTresortMoney::class),
            'versment_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainUser(WalletVersement::class),

            'som_commission' =>  $som_commission_year . ' ' . robus()->wallet->currencie->code,
        ], 200);
    }


    public function historical_year_integrate()
    {


        $som_commission_year =
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletBank::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletDeposit::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletPayment::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(BankCard::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletPhoneCredit::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletTransaction::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletReload::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletBankSend::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletPush::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletXbet::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletDjamo::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletTresortMoney::class) +
            $this->transactionAccount->getYearTransactionGainIntegrate(WalletVersement::class) +

            $this->transactionAccount->getYearTransactionGainIntegrate(WalletInter::class);

        return response()->json([
            'success' => true,
            'bank_transaction_month' =>    $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletBank::class),
            'deposit_transaction_month' => $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletDeposit::class),
            'payment_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletPayment::class),
            'reload_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletReload::class),
            'transaction_transaction_month' => $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletTransaction::class),
            'inter_transaction_month' =>  $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletInter::class),
            'xbet_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletXbet::class),

            'bank_send_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletBankSend::class),
            'push_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletPush::class),
            'djamo_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletDjamo::class),
            'tresort_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletTresortMoney::class),
            'versment_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletVersement::class),

            'phonecredit_transaction_month' =>   $this->transactionAccount->getYearTransactionSingleGainIntegrate(WalletPhoneCredit::class),
            'som_commission' =>  $som_commission_year . ' ' . robus()->wallet->currencie->code,
        ], 200);
    }



    public function drawal_commission_masters()
    {

        try {

            $data = [];

            $wallet_user = robus();


            $transactionTypes = [
                WalletBank::class,
                WalletDeposit::class,
                WalletPayment::class,
                WalletTransaction::class,
                WalletInter::class,
                WalletPhoneCredit::class,
                WalletBankSend::class,
                WalletPush::class,
                WalletXbet::class,
                WalletDjamo::class,
                WalletTresortMoney::class,
                WalletVersement::class,
                BankCard::class
            ];


            foreach ($transactionTypes as $transactionType) {
                $transactions = $this->transactionAccount->getUserAllCumulTransactions($transactionType);
                $totalCommission = $transactions->sum('commission_masters');
                $data[] = $totalCommission;

                $transactions->update([
                    'commission_masters' => 0,
                    // 'commissions_admin' => 0,
                ]);
            }

            $totalCommissionSum = array_sum($data);

            if ($totalCommissionSum == 0) {
                return response()->json([
                    'success' => false,
                    'message' => ('Votre somme de commission est nul .')
                ]);
            } else {

                // Update Info valeurs

                $amountSolde = (float) $wallet_user->wallet->amount + (float) $totalCommissionSum;

                $valeurReceived = WithMerchant::create([
                    'amount_with_draw' => $totalCommissionSum,
                    'sid_user_id' => $wallet_user->id,
                    'amount_solde' => $amountSolde,
                    'type_transaction' => "COMMISSION",
                    'status' => "SUCCESS",
                    'date_removed' => Carbon::now(),
                ]);

                $wallet_user->wallet->update([
                    'reload_by' => robus()->firstname . ' ' . robus()->lastname,
                    'sid_user_relod' => robus()->id,
                    'amount' => DB::raw('amount+'  .  $valeurReceived->amount_with_draw),
                ]);

                $msg = 'Vous avez transferé vos commission sur votre compte';
                $msg_title = 'Remonté les commissions ';

                $wallet_user->notify(new UserNotification([
                    'title' => $msg_title,
                    'message' => $msg,
                ]));

                if ($wallet_user->country->code == "CI") {

                    $message = 'Vous avez transféré une commission de ' . $valeurReceived->amount_with_draw . ' ' . $wallet_user->wallet->currencie->code . ' le '
                        . $valeurReceived->created_at  . '. ROBUS vous remercie.';

                    $encode = substr(robus()->phone,  -10);
                } else {


                    if ($wallet_user->email != null) {

                        notifyQuietly(fn () => Mail::to($wallet_user->email)->send(new UvSend('Vous avez transféré une commission de ' . $valeurReceived->amount_with_draw . ' ' . $wallet_user->wallet->currencie->code . ' le '
                            . $valeurReceived->created_at  . ' Robus vous remercie')));
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => ('Votre transfert de commission est effectué avec succès.')
                ]);
            }
        } catch (\Exception $exception) {
            $message = __('message.is not providers transactions');
            return json_message_response(false, $message, 333);
        }
    }

    public function masters_under_distributors()
    {
        $under_distributors =    $this->transactionAccount->getUnderDistributorsUser();

        return response()->json([
            'success' => true,
            'under_distributors' => robus()->is_master ?  new UnderCollection($under_distributors) : " Vous devez etre un Masters"
        ]);
    }


    public function comzone_under_distributors()
    {
        $under_distributors =    $this->transactionAccount->getUnderDistributorsComUser();

        return response()->json([
            'success' => true,
            'under_distributors' => robus()->is_com_zone ? new UnderCollection($under_distributors) : "Vous devez être un COM ZONE",
        ]);
    }


    public function masters_com_zones()
    {
        $under_distributors =    $this->transactionAccount->getMastersUser();

        return response()->json([
            'success' => true,
            'under_distributors' => robus()->is_com_zone ? new UnderCollection($under_distributors) : "Vous devez être un COM ZONE",
        ]);
    }


    public function custumers_com_zones()
    {
        $under_distributors =    $this->transactionAccount->getCustmersUser();

        return response()->json([
            'success' => true,
            'under_distributors' => robus()->is_com_zone ? new UnderCollection($under_distributors) : "Vous devez être un COM ZONE",
        ]);
    }

    public function add_under_distributor(Request $request)
    {

        $admins = $this->validatedamountDays->adminCiv();

        $validator = Validator::make(

            $request->all(),
            [
                "num_wallet" => 'required',
            ],
            [

                'num_wallet.required' => 'Votre numero est obligatoire',

            ]
        );

        if ($validator->fails()) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'Champ is required ',
                    'data' => $validator->errors()
                ],
                333
            );
        }



        try {


            $wallet_search = $this->robusTransactionService->searchWalletRobus($request->num_wallet);

            if (!$wallet_search || $request->num_wallet == robus()->wallet->wallet_id) {

                return response()->json([
                    'success' => false,
                    'message' => 'Ce numéro n\'est pas ROBUS ou est votre numéro',
                ], 333);
            }

            // verify id under distributor existe
            if ($wallet_search->sidUser->master_id == robus()->id) {

                return response()->json([
                    'success' => false,
                    'message' => 'Désolé ce numero existe deja dans votre reseau !!!',
                ], 333);
            }

            if ($wallet_search->sidUser->id == robus()->id || $wallet_search->sidUser->is_company || $wallet_search->sidUser->is_master || $wallet_search->sidUser->is_admin  || $wallet_search->sidUser->is_supervisor || $wallet_search->sidUser->is_distributer) {

                return  json_message_response(false, "Desolé Ce wallet n'es pas pour un sous distributeur  !!!", 333);
            } else {


                // Update Users
                $wallet_search->sidUser->update(
                    [
                        'master_id' => robus()->id,
                        'is_accepted'  => false,
                    ]
                );

                // Message admin
                Notification::send($admins, new AdminNotification('Demande de liaison sous distributeur'));

                if ($admins->count() > 0) {

                    foreach ($admins  as $user) {

                        $admin_single = SidUser::find($user->id);

                        $notifs = $admin_single->unreadNotifications;
                        event(new AdminNotifEvent($notifs));
                    }
                }

                if (robus()->email != null) {
                    notifyQuietly(fn () => Mail::to(robus()->email)->send(new NewAdmin("Vous avez fais une demande de liaison du sous distributeur "  . $wallet_search->sidUser->firstname  . ' ' .  $wallet_search->sidUser->firstname . env('APP_NAME'))));
                }

                return  json_message_response(true, "Sous distributeur " . $wallet_search->sidUser->firstname . ' ' . $wallet_search->sidUser->lastname .  " ajouté a votre reseau ", 333);
            }
        } catch (\Exception $exception) {
            return response()->json([
                'success' => false,
                'message' => 'une erreur inattendue s\'est produite. veuillez informer Support client ROBUS',
            ], 333);
        }
    }
}
