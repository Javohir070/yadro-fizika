# Egov IIP: radiatsion monitoring bo'limi — dizayn

Tasdiqlangan: 2026-12-18.

## Maqsad
Yadro fizikasi instituti "Raqamli hukumat" IIP/RMP ga radiatsion monitoring ma'lumotini beradi.
Egov so'rov yuboradi, tizim JSON qaytaradi. Xodimlar ma'lumotni shu admin panelda kiritadi.

## Yondashuvlar
1. **Admin panelga modul (tanlandi).** Login va rollar bitta. Kamchiligi: sayt to'xtasa, API ham to'xtaydi (TY: 99,9%).
2. Alohida Laravel tizimi (`inp-radiatsiya-src`). Mustaqil ishlaydi, lekin ikkita tizimni yuritish kerak.

## API
`GET|POST /api/iip/v1/radiation-monitoring`, `GET /api/iip/v1/health`.
Middleware tartibi: jurnal → IP → Basic Auth. Maydonlar, kodlar va kataloglar TY (6- va 9-bo'limlar) bilan bir xil.
`api/iip/*` yo'llaridagi har qanday xato ham TY formatidagi JSON bo'ladi; saytning boshqa API'lari o'zgarmaydi.

## Vaqt
Sayt `UTC` da ishlaydi va shunday qoladi. Modul vaqtni UTC da saqlaydi; panelga kiritish, ko'rsatish va
API javobi `IIP_TIMEZONE` (standart `Asia/Tashkent`) bo'yicha bo'ladi.

## Panel va ruxsatlar
- `Radiatsion monitoring`: umumiy holat, o'lchovlar, o'lchov nuqtalari, avariya holatlari.
- `IIP jurnali`: alohida ruxsat, chunki JShShIR saqlanadi.

## Qoidalar
- Me'yor chegaralarini dastur o'ylab topmaydi: ular bo'sh qoladi, mas'ul xizmat kiritadi.
- O'lchov paytidagi chegaralar o'lchov bilan birga saqlanadi; keyin me'yor o'zgarsa, eski holat o'zgarmaydi.
- O'lchagan xodim ismi API'da berilmaydi.
- Testlar faqat `:memory:` bazada ishlaydi; aks holda darhol to'xtaydi.
- Ma'lumot har oy beriladi (har kuni emas): davr ko'rsatilmasa API oxirgi 62 kunni qaytaradi, panel shu oy
  o'lchov kiritilmagan nuqtalarni ko'rsatadi. TY 6.1-jadvalida ham "oxirgi 62 kun" deb yozilgan.

## Bu ishga kirmaydi
IMUT tarmog'i, server nginx sozlamasi, STIR, qaror bandi va TY imzolari.

## Serverga chiqarish
1. `.env` ga `.env.example` dagi `IIP_*` qatorlarini qo'shib to'ldirish.
2. `php artisan migrate --force`, so'ng `php artisan db:seed --class=RoleAndPermissionSeeder --force`.
3. `php artisan db:seed --class=MonitoringPointSeeder --force` (boshlang'ich nuqtalar, me'yorsiz).
4. `php artisan optimize` (kesh yangilanmasa, yangi yo'llar ko'rinmaydi).
5. nginx: ommaviy domenda `location ^~ /api/iip/ { return 404; }`; IMUT manzilida (`10.190.x.x`) faqat
   `/api/iip/` ochiq bo'lsin va `fastcgi_param HTTP_AUTHORIZATION $http_authorization;` uzatilsin.
6. Egov serverining aniq IP manzili berilgach, `IIP_ALLOWED_IPS` da faqat shuni qoldirish.
