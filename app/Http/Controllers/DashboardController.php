<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Member;
use App\Models\Menu;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // ================= DATE FILTER =================
        $from = $request->query('from');
        $to   = $request->query('to');

        $isFiltered = filled($from) || filled($to);

        $rangeFrom = null;
        $rangeTo   = null;

        if ($isFiltered) {
            $rangeFrom = $from ? Carbon::parse($from)->startOfDay() : Carbon::parse($to)->startOfDay();
            $rangeTo   = $to ? Carbon::parse($to)->endOfDay() : Carbon::parse($from)->endOfDay();

            // If from > to by mistake, swap them
            if ($rangeFrom->gt($rangeTo)) {
                [$rangeFrom, $rangeTo] = [$rangeTo->copy()->startOfDay(), $rangeFrom->copy()->endOfDay()];
            }
        }

        $stats = [
            'orders_total'    => 0,
            'orders_completed' => 0,
            'orders_canceled' => 0,
            'orders_today'    => 0,
            'orders_pending'  => 0,
            'orders_new'      => 0,
            'orders_revenue'  => 0,
            'orders_revenue_completed' => 0,
            'orders_revenue_confirmed' => 0,
            'orders_revenue_pending'   => 0,
            'orders_revenue_canceled'  => 0,
            'orders_discount_total'    => 0,
            'revenue_today'   => 0,
            'revenue_completed_today' => 0,
            'members_total'   => 0,
            'members_pending' => 0,
            'members_golden'  => 0,
            'reviews_total'   => 0,
            'reviews_pending' => 0,
            'menu_items'      => 0,
            'categories'      => 0,
            'offers_active'   => 0,
            'branches'        => 0,
        ];

        $orderStatusCounts = collect();
        $recentOrders = collect();
        $recentMembers = collect();
        $monthlyRevenue = collect();

        if ($user->can('orders-show')) {
            // Base order query — scoped to the user's branch; apply the date range when filtered, otherwise include all orders
            $orderBase = Order::forUserBranch();
            if ($isFiltered) {
                $orderBase->whereBetween('created_at', [$rangeFrom, $rangeTo]);
            }

            $orderStatusCounts = (clone $orderBase)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $stats['orders_total']    = (clone $orderBase)->count();
            $stats['orders_pending']  = (int) ($orderStatusCounts['pending'] ?? 0);
            $stats['orders_completed'] = (int) ($orderStatusCounts['completed'] ?? 0);
            $stats['orders_canceled']  = (int) ($orderStatusCounts['canceled'] ?? 0);
            $stats['orders_new']      = (clone $orderBase)->whereNull('viewed_at')->count();

            // (1) Total Order Amount — ALL orders, every status (pending/confirmed/
            //     completed/canceled ...), same date range + branch scope as the rest.
            //     This is gross order value, not recognized revenue.
            $stats['orders_revenue'] = (float) (clone $orderBase)
                ->sum('final_amount');

            // (2) Completed Order Revenue — ONLY status = completed.
            //     Canceled / pending / confirmed orders can never land here.
            $stats['orders_revenue_completed'] = (float) (clone $orderBase)
                ->where('status', 'completed')
                ->sum('final_amount');

            // Per-status breakdown so the revenue panel always reconciles with (1).
            $stats['orders_revenue_confirmed'] = (float) (clone $orderBase)
                ->where('status', 'confirmed')
                ->sum('final_amount');

            $stats['orders_revenue_pending'] = (float) (clone $orderBase)
                ->where('status', 'pending')
                ->sum('final_amount');

            $stats['orders_revenue_canceled'] = (float) (clone $orderBase)
                ->where('status', 'canceled')
                ->sum('final_amount');

            // (3) Total Discounts — existing order discount calculation
            //     (offer + member + coupon, capped at the order subtotal).
            $stats['orders_discount_total'] = (float) (clone $orderBase)
                ->sum('discount_amount');

            // "Today's" metrics are shown only when no filter is selected
            if (! $isFiltered) {
                $stats['orders_today']  = Order::forUserBranch()->whereDate('created_at', today())->count();
                // same rule as Total Order Amount: every status
                $stats['revenue_today'] = (float) Order::forUserBranch()
                    ->whereDate('created_at', today())
                    ->sum('final_amount');
                $stats['revenue_completed_today'] = (float) Order::forUserBranch()->where('status', 'completed')
                    ->whereDate('created_at', today())
                    ->sum('final_amount');
            }

            $recentOrdersQuery = Order::forUserBranch();
            if ($isFiltered) {
                $recentOrdersQuery->whereBetween('created_at', [$rangeFrom, $rangeTo]);
            }
            $recentOrders = $recentOrdersQuery
                ->latest()
                ->take(10)
                ->get(['id', 'customer_name', 'customer_phone', 'final_amount', 'status', 'payment_status', 'created_at', 'viewed_at']);

            // Monthly order-value chart — same rule as Total Order Amount (all statuses),
            // shown only in the unfiltered (default) view
            if (! $isFiltered) {
                $monthlyRevenue = Order::forUserBranch()
                    ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
                    ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, SUM(final_amount) as total")
                    ->groupBy('month_key')
                    ->orderBy('month_key')
                    ->pluck('total', 'month_key');
            }
        }

        if ($user->can('members-show')) {
            $memberBase = Member::query();
            if ($isFiltered) {
                $memberBase->whereBetween('created_at', [$rangeFrom, $rangeTo]);
            }

            $stats['members_total']   = (clone $memberBase)->count();
            $stats['members_pending'] = (clone $memberBase)->where('is_student', true)->where('approval_status', 'pending')->count();
            $stats['members_golden']  = (clone $memberBase)->where('type', 'golden')->count();

            $recentMembers = (clone $memberBase)
                ->latest()
                ->take(6)
                ->get(['id', 'name', 'phone', 'unique_card_number', 'type', 'approval_status', 'is_student', 'created_at']);
        }

        if ($user->can('reviews-show')) {
            $reviewBase = Review::query();
            if ($isFiltered) {
                $reviewBase->whereBetween('created_at', [$rangeFrom, $rangeTo]);
            }

            $stats['reviews_total']   = (clone $reviewBase)->count();
            $stats['reviews_pending'] = (clone $reviewBase)->where('status', 'pending')->count();
        }

        // Catalog data — these are "current total counts"; the date filter does not apply
        if ($user->can('menu-list')) {
            $stats['menu_items'] = Menu::count();
        }

        if ($user->can('category-list')) {
            $stats['categories'] = Category::count();
        }

        if ($user->can('offers-show')) {
            $stats['offers_active'] = Offer::where('is_active', true)->count();
        }

        if ($user->can('branch-list')) {
            $stats['branches'] = Branch::count();
        }

        $hasDashboardWidgets = $user->hasDashboardWidgets();

        $userBranch = $user->hasAllBranchAccess() ? null : $user->branch;

        return view('dashboard', compact(
            'stats',
            'recentOrders',
            'recentMembers',
            'orderStatusCounts',
            'monthlyRevenue',
            'hasDashboardWidgets',
            'userBranch',
            'isFiltered',
            'from',
            'to',
            'rangeFrom',
            'rangeTo'
        ));
    }
}