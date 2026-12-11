<?php

namespace App\Http\Controllers;

use App\Models\BusinessApplication;
use App\Support\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "İşletmeni ekle" başvuru formu (restoran sitesinde, giriş gerektirmez) (restoran / mağaza). Başvuru yönetim panelinde onaylanır. */
class BusinessApplicationController
{
    public function show(): View
    {
        return view('business.apply', [
            'cuisines' => DB::table('cuisines')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']),
            'cities' => DB::table('cities')->orderBy('name')->get(['id', 'name']),
            'districts' => DB::table('districts')->orderBy('name')->get(['id', 'city_id', 'name']),
            'membership' => Membership::settings(),
            'vipRemaining' => Membership::vipRemaining(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => preg_replace('/\D+/', '', (string) $request->input('phone')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'sign_name' => ['required', 'string', 'min:2', 'max:120'],
            'owner_name' => ['required', 'string', 'max:60'],
            'owner_surname' => ['required', 'string', 'max:60'],
            'business_type' => ['required', Rule::in(array_keys(BusinessApplication::TYPES))],
            'branch_count' => ['required', 'integer', 'min:1', 'max:500'],
            'cuisine_id' => ['nullable', 'required_if:business_type,restaurant', Rule::exists('cuisines', 'id')->where('is_active', true)],
            'store_type' => ['nullable', 'required_if:business_type,store', Rule::in(array_keys(BusinessApplication::STORE_TYPES))],
            'product_count' => ['required', 'integer', 'min:1', 'max:100000'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')->where('city_id', (int) $request->input('city_id'))],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email'),
                Rule::unique('business_applications', 'email')->where('status', 'pending')],
            'phone' => ['required', 'regex:/^0?[2-5]\d{9}$/'],
            'terms' => ['accepted'],
        ], [
            'required' => ':Attribute boş bırakılamaz.',
            'integer' => ':Attribute bir sayı olmalı.',
            'string' => ':Attribute geçersiz.',
            'email' => 'Geçerli bir e-posta adresi yaz.',
            'in' => ':Attribute geçersiz.',
            'exists' => 'Seçilen :attribute geçersiz.',
            'min.string' => ':Attribute en az :min karakter olmalı.',
            'max.string' => ':Attribute en fazla :max karakter olabilir.',
            'min.numeric' => ':Attribute en az :min olmalı.',
            'max.numeric' => ':Attribute en fazla :max olabilir.',
            'city_id.required' => 'İl seç.',
            'district_id.required' => 'İlçe seç.',
            'business_type.required' => 'İş tipini seç.',
            'cuisine_id.required_if' => 'Mutfak türünü seç.',
            'store_type.required_if' => 'İşletme türünü seç.',
            'district_id.exists' => 'Seçilen ilçe bu ile ait değil.',
            'email.unique' => 'Bu e-postayla kayıtlı bir hesap ya da bekleyen bir başvuru var.',
            'phone.regex' => 'Telefonu 05XX XXX XX XX ya da 0XXX XXX XX XX biçiminde yaz.',
            'terms.accepted' => 'Devam etmek için başvuru koşullarını onaylamalısın.',
        ], [
            'sign_name' => 'tabela adı', 'owner_name' => 'ad', 'owner_surname' => 'soyad', 'business_type' => 'iş tipi',
            'branch_count' => 'şube sayısı', 'product_count' => 'ürün sayısı', 'city_id' => 'il', 'district_id' => 'ilçe',
            'email' => 'e-posta', 'phone' => 'telefon',
        ]);

        $isRestaurant = $data['business_type'] === 'restaurant';

        BusinessApplication::create([
            'sign_name' => trim($data['sign_name']),
            'owner_name' => trim($data['owner_name']),
            'owner_surname' => trim($data['owner_surname']),
            'business_type' => $data['business_type'],
            'branch_count' => (int) $data['branch_count'],
            'cuisine_id' => $isRestaurant ? (int) $data['cuisine_id'] : null,
            'store_type' => $isRestaurant ? null : $data['store_type'],
            'product_count' => (int) $data['product_count'],
            // VIP talebi yalnızca kontenjan varken alınır; kesin karar onayda verilir.
            'wants_vip' => $request->boolean('wants_vip') && Membership::vipRemaining() > 0,
            'city_id' => (int) $data['city_id'],
            'district_id' => (int) $data['district_id'],
            'email' => $data['email'],
            'phone' => '0'.substr($data['phone'], -10),
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('partner.register')->with('tg_applied', trim($data['sign_name']));
    }
}
