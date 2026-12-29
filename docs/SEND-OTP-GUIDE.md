# WhatsApp Send API — Dev Guide

Ei document holo ei platform-e connect kora WhatsApp number diye **nijer app
theke OTP/message pathanor jonno** complete API reference.

## Overview

Tumi tomar nijer app theke `wa.bazardev.com`-er gateway API call korbe,
nijer subscriber key diye — gateway bujhe nei kon number theke pathate
hobe, ar nirapode asol WhatsApp-e message pathiye dey.

<!--ADMIN-ONLY-->
**Internal architecture (admin only):**

```
Tomar nijer app (backend)
      │
      │  POST /api/v1/messages/send
      │  X-API-Key: <tomar NIJER subscriber key>
      ▼
┌───────────────────────┐              ┌──────────────────────┐
│  social-media-         │   internal   │  whastapp-automation  │
│  automation (gateway)  │ ───────────▶ │  (Node + Baileys)     │ ───▶ WhatsApp
│  wa.bazardev.com       │  engine key  │  127.0.0.1:3000       │
└───────────────────────┘              └──────────────────────┘
```

Asol engine (`127.0.0.1:3000`) internal, public-e kokhono expose kora na,
ar kono app sorasori oita call korbe na. Gateway tomar API key diye bujhe
nei kon number theke pathate hobe, tarপর internal-e asol engine-ke call
kore.
<!--END-ADMIN-ONLY-->

---

## 1. API Key kothay pabe

1. `https://wa.bazardev.com` e login koro (account na thakle banao).
2. Sidebar-e **WhatsApp Subscribers → Add → Connect** — QR code scan koro
   nijer phone diye (WhatsApp → Linked Devices → Link a Device).
3. Connect hoye gele oi **same Connect page**-e-i ekta **"Your API Key"**
   box dekhte pabe — oikhan theke copy koro.
4. Key leak/compromise hole oi page-er **Regenerate** button diye notun key
   banao — purono-ta shathe shathe bondho hoye jay.

> প্রতিটা connected number-er নিজের আলাদা API key। একটা key দিয়ে শুধু সেই
> একটা number-i control kora jay — onno karo number na, chaile-o na।

---

## 2. Base URL

```
https://wa.bazardev.com
```

---

## 3. Endpoint — Send Message / OTP

```
POST /api/v1/messages/send
```

### Headers

| Header | Required | Value |
|---|---|---|
| `X-API-Key` | ✅ হ্যাঁ | তোমার নিজের subscriber API key (ধাপ ১ দেখো) |
| `Content-Type` | ✅ হ্যাঁ | `application/json` |

### Body params

| Param | Type | Required | Details |
|---|---|---|---|
| `numbers` | `array<string>` | ✅ হ্যাঁ | পাঠানোর নম্বরের লিস্ট। Local BD format-i দেওয়া যায় (`01XXXXXXXXX`) — engine নিজেই `880...` এ normalize করে। সর্বোচ্চ ২০০টা নম্বর/request। |
| `text` | `string` | ✅ হ্যাঁ | মেসেজ/OTP-এর টেক্সট। সর্বোচ্চ ৪০০০ ক্যারেক্টার। `\n` দিয়ে newline দেওয়া যায়। |

`sessionId` দেওয়ার দরকার নেই — তোমার API key থেকেই সেটা ঠিক হয়ে যায়। যদি তুমি
তাও পাঠাও, সেটা **ignore** করা হবে (অন্য কারো session touch করা যায় না)।

### Request example

```bash
curl -X POST https://wa.bazardev.com/api/v1/messages/send \
  -H "X-API-Key: YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "numbers": ["01XXXXXXXXX"],
    "text": "Apnar OTP code: 123456\nMeyad: 10 minute."
  }'
```

```php
// Laravel example (Hisab app-e ei pattern-ei use kora hoyeche)
$response = Http::withHeaders(['X-API-Key' => config('services.sma.api_key')])
    ->timeout(10)
    ->post(rtrim(config('services.sma.base_url'), '/').'/api/v1/messages/send', [
        'numbers' => [$user->phone],
        'text' => "Apnar OTP code: {$code}\nMeyad: 10 minute.",
    ]);

if (! $response->successful() || ! ($response->json('ok') ?? false)) {
    Log::error("[OTP][WhatsApp] send failed status={$response->status()} body={$response->body()}");
}
```

> ⚠️ `config('services.sma.*')` use koro, `env()` sorasori na — Laravel
> config cache on thakle raw `env()` real value dey na, tokhon auth header
> attach hoy na ar send silently fail kore (ei bug-ta Hisab-e hoyechilo
> age, fix kora hoyeche — same mistake avoid koro).

---

## 4. Responses

### ✅ 200 OK — Success

```json
{
  "ok": true,
  "sessionId": "shop_8801700000000",
  "delayMs": 1200,
  "jitterMs": 400,
  "total": 1,
  "sent": 1,
  "failed": 0,
  "results": [
    { "number": "8801XXXXXXXXX", "ok": true }
  ]
}
```

| Field | Details |
|---|---|
| `ok` | `true` hole request process hoyeche |
| `sessionId` | tomar nijer connected session (automatic, tomar key theke resolve hoyeche) |
| `total` / `sent` / `failed` | koyta number-e try hoyeche, koyta success/fail |
| `results` | each number-er individual status |

### ❌ 401 Unauthorized — API key missing

```json
{ "ok": false, "message": "X-API-Key header required." }
```
**Karon:** `X-API-Key` header-i pathao nai.

### ❌ 401 Unauthorized — Invalid API key

```json
{ "ok": false, "message": "Invalid API key." }
```
**Karon:** key-ta vul, ba regenerate korar pore purono key diye call korecho.

### ❌ 409 Conflict — Number connected na

```json
{
  "ok": false,
  "message": "Your WhatsApp number is not connected right now. Reconnect it in the admin panel."
}
```
**Karon:** tomar WhatsApp session disconnect/expired hoye geche. Admin
panel-e giye **Connect** page theke abar QR scan koro.

### ❌ 422 Unprocessable Entity — Validation error

```json
{
  "message": "The numbers field is required.",
  "errors": {
    "numbers": ["The numbers field is required."]
  }
}
```
**Karon:** `numbers` ba `text` pathao nai, khali array dieco, ba `numbers`
200-ta theke beshi / `text` 4000 character theke boro.

### ❌ 429 Too Many Requests

**Karon:** rate limit (nicher section dekho) peroye geche.

---

## 5. Rate limits

| Limit | Value |
|---|---|
| Per API key | `60 requests/minute` (gateway-level, sob user-er jonno shomo) |
| Per message batch | `200 numbers/request` |
| Engine-level send delay | `~1200ms` prottek number-er majhe (bypass kora jay na) |

Bulk/unsolicited message pathale number WhatsApp-e ban hote pare (Baileys
unofficial library) — tai sudhu nijer real user-der-e, real OTP/notification
hisebe pathao.

---

## 6. Security notes

- API key leak hole shudhu **tomar nijer** number spam/ban hobar risk-e
  porbe, onno karo na — key-ta `.env`-e rekho, kokhono commit/share koro
  na. Leak hole sathe sathe Connect page theke **Regenerate** chepo.
- Ekta number = ekta subscriber/session — same phone diye duto alada
  subscriber banano jay na (unique).

<!--ADMIN-ONLY-->
- Engine (`127.0.0.1:3000`) kokhono directly call korar try koro na —
  internal-i, outside theke reachable na, ar eta future-e change hote pare
  without notice.
<!--END-ADMIN-ONLY-->

---

<!--ADMIN-ONLY-->
## Shahajjo lagle

Server admin-ke janao — `pm2 logs whatsapp-automation` diye engine-er log
dekha jay, ar `storage/logs/laravel.log` (ei repo-r) diye gateway-site
error dekha jay.
<!--END-ADMIN-ONLY-->
