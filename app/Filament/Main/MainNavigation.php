<?php

namespace App\Filament\Main;

use App\Models\DisbursementVoucher;
use App\Models\LiquidationReport;
use App\Models\RequestSchedule;
use App\Models\TravelOrder;
use App\Models\User;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

use function Filament\Support\original_request;

class MainNavigation
{
    public static function register(Panel $panel, User $user): void
    {
        $id = $user->id;
        $employee = $user->employee_information;
        $office = $employee?->office_id;
        $position = $employee?->position_id;

        $isPresident = $office == 51 && $position == 34;
        $isAccountant = ($position == 15 && $office == 3) || $position == 41;
        $isAuditor = $office == 61 && $position == 31;
        $isFinance = $office == 25 && in_array($position, [12, 38]);
        $isMotorpoolStaff = $office == 32;
        $isSupply = $office == 49 || $id == 375;
        $isCustodian = $user->petty_cash_fund()->exists();
        $headsCostCenter = $employee && $employee->office?->head_employee?->id == $employee->id
            && DB::table('cost_centers')->where('office_id', $office)->exists();
        $createsWfp = $headsCostCenter || DB::table('wpf_personnels')->where('user_id', $id)->exists();
        $managesArchives = in_array($position, [24, 12, 15, 38]) && ($position == 24 || $id == 19 || $id == 375 || $isAccountant);

        $vouchers = DisbursementVoucher::whereSignatoryId($id)
            ->where('current_step_id', '<=', 4000)
            ->where('previous_step_id', '<=', 4000)
            ->whereNull('cancelled_at')
            ->count();
        $liquidations = LiquidationReport::whereSignatoryId($id)->whereNull('cancelled_at')->count();
        $travelOrders = TravelOrder::whereRelation('signatories', fn (Builder $query) => $query->where('user_id', $id)->where('is_approved', 0))->count();
        $vehicleApprovals = $id == 64 ? RequestSchedule::where('status', 'Pending')->count() : 0;
        $vehicleAssignments = $isMotorpoolStaff ? RequestSchedule::where('status', 'Approved')->whereNull('driver_id')->count() : 0;

        $wfp = config('app.wfp_url');

        self::group($panel, 'Disbursement Vouchers', [
            self::link('Drafts', '#'),
            self::page('Submitted', 'requisitioner.disbursement-vouchers.index'),
            self::page('Cancelled', 'requisitioner.disbursement-vouchers.cancelled'),
            self::page('For Signature', 'signatory.disbursement-vouchers.index', pending: $vouchers),
        ], $vouchers);

        self::group($panel, 'Cash Advances', [
            self::page('Liquidation Status', 'requisitioner.disbursement-vouchers.liquidation.status'),
            self::page('Notices', 'requisitioner.ca-reminders', $isPresident || $isAccountant || $isAuditor),
            self::page('Aging Report', 'requisitioner.reports.cash-advance-aging', $isAccountant || $isFinance || $isPresident || $isAuditor),
        ], $liquidations);

        self::group($panel, 'Liquidation Reports', [
            self::link('Drafts', '#'),
            self::page('Submitted', 'requisitioner.liquidation-reports.index'),
            self::page('Cancelled', 'requisitioner.liquidation-reports.cancelled'),
            self::page('For Signature', 'signatory.liquidation-reports.index', pending: $liquidations),
        ], $liquidations);

        self::group($panel, 'Travel Orders', [
            self::link('Drafts', '#'),
            self::page('Submitted', 'requisitioner.travel-orders.index'),
            self::page('For Signature', 'signatory.travel-orders.index', pending: $travelOrders),
        ], $travelOrders);

        self::group($panel, 'Itineraries', [
            self::page('My Itineraries', 'requisitioner.itinerary.index'),
        ]);

        self::group($panel, 'Petty Cash Vouchers', [
            self::page("Accountant's Dashboard", 'pcv.accountant.dashboard', $isAccountant),
            self::page('Petty Cash Vouchers', 'pcv.index', $isCustodian),
            self::page('Report on Paid Petty Cash Vouchers', 'pcv.rppcv'),
            self::page('Petty Cash Fund Record', 'pcv.pcf.record'),
            self::page('Replenish Petty Cash Fund', 'pcv.pcf.replenish', $isCustodian),
        ]);

        self::group($panel, 'Motorpool', [
            self::page('Request Vehicle', 'requisitioner.motorpool.index'),
            self::page('Vehicle Requests', 'motorpool.request.index', $isMotorpoolStaff, $vehicleAssignments),
            self::page('Vehicle Schedules', 'motorpool.view-schedule'),
            self::page('Fuel Slips', 'motorpool.request.fuel-requisition', $isMotorpoolStaff),
            self::page('For Signature', 'signatory.motorpool.for-signature', $id == 64, $vehicleApprovals),
            self::page('Signed', 'signatory.motorpool.signed', $id == 64),
        ], $vehicleApprovals + $vehicleAssignments);

        self::group($panel, 'Work & Financial Plan', [
            self::link('Try new WFP ✨', "$wfp/dashboard"),
            self::link('Pricelist Document ✨', "$wfp/wfp/supplies"),
            self::page('WFP Period ✨', 'wfp.wfp-types', $isFinance),
            self::link('Requested Supplies ✨', "$wfp/wfp/supply-requests", $isAccountant),
            self::page('Assign Personnel', 'wfp.assign-personnel', $headsCostCenter),
            self::link('Request Item ✨', "$wfp/wfp/supply-requests"),
            self::link('Create WFP', "$wfp/wfp/fund-allocation-batches", $createsWfp),
            self::link('WFP Submissions ✨', "$wfp/wfp/wfps/submitted/wfp", $createsWfp),
            self::link('Requested Supplies ✨', "$wfp/wfp/supply-requests", $isSupply),
        ]);

        self::group($panel, 'Activity Designs');
        self::group($panel, 'Cashier Reports');
        self::group($panel, 'Cashier Operations');

        self::group($panel, 'Archives', [
            self::page('Archived Documents', 'archiver.view-archives', $managesArchives),
            self::page('Upload Documents', 'archiver.archive-doc.create', $managesArchives),
            self::page('Upload Legacy Documents', 'archiver.archive-leg-doc.create', $managesArchives),
            self::page('Upload Stale / Cancelled Cheques', 'archiver.archive-cheques.create', $managesArchives),
            self::link('Assign Documents', route('requisitioner.travel-orders.index'), $managesArchives),
        ]);
    }

    private static function group(Panel $panel, string $label, array $items = [], int $pending = 0): void
    {
        $panel->navigationGroups([
            NavigationGroup::make($label)
                ->collapsed()
                ->extraSidebarAttributes($pending ? ['style' => "--pending: '$pending'"] : []),
        ]);
        $panel->navigationItems(array_map(fn (NavigationItem $item) => $item->group($label), $items));
    }

    private static function page(string $label, string $route, bool $visible = true, int $pending = 0): NavigationItem
    {
        return self::link($label, route($route), $visible)
            ->badge($pending ? (string) $pending : null)
            ->activeWhen(fn (): bool => original_request()->routeIs($route));
    }

    private static function link(string $label, string $url, bool $visible = true): NavigationItem
    {
        return NavigationItem::make($label)->url($url)->visible($visible);
    }
}
