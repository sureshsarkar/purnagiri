<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Gallery;
use App\Models\Setting;
use App\Models\User;
use App\Models\YatraSchedule;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const NOTE = "\n\n(सामान्य परिचय — विस्तृत एवं सत्यापित जानकारी आयोजन समिति द्वारा Admin Panel > Destination Management से जोड़ी/अपडेट की जाएगी।)";

    public function run(): void
    {
        $this->call(RbacSeeder::class);
        $this->settings();
        $this->schedule();
        $this->destinations();

        // Real admin from environment (production-safe). No default password is ever created.
        if (env('SUPER_ADMIN_EMAIL') && env('SUPER_ADMIN_PASSWORD')) {
            User::makeSuperAdmin(env('SUPER_ADMIN_NAME', 'Super Admin'), env('SUPER_ADMIN_EMAIL'), env('SUPER_ADMIN_PASSWORD'));
        }

        // Demo data is opt-in: SEED_DEMO=true php artisan db:seed  (or --class=DemoSeeder). Never in production.
        if (! app()->environment('production') && filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoSeeder::class);
        }
    }

    private function settings(): void
    {
        // Only demo-friendly values the client has not supplied yet; everything is editable in Website Settings.
        foreach (['ticket_price' => '1500'] as $k => $v) {
            if (! Setting::where('setting_key', $k)->exists()) {
                Setting::set($k, $v);
            }
        }
    }

    private function schedule(): void
    {
        if (YatraSchedule::exists()) {
            return;
        }
        $p = 'श्री माता पूर्णागिरि धाम';
        $s = 'सिद्ध बाबा मंदिर – नेपाल';
        $g = 'गुरुद्वारा नानक मत्ता साहिब';
        $rows = [
            ['यात्रा प्रारंभ', 'Yatra Departure', null, '2027-03-13', '16:00'],
            ['श्री माता पूर्णागिरि धाम दर्शन', 'Shri Mata Purnagiri Dhaam Darshan', $p, '2027-03-15', '04:30'],
            ['सिद्ध बाबा मंदिर दर्शन (नेपाल)', 'Siddh Baba Mandir Darshan (Nepal)', $s, '2027-03-16', '05:00'],
            ['गुरुद्वारा नानक मत्ता साहिब दर्शन', 'Gurudwara Nanak Matta Sahib Darshan', $g, '2027-03-16', '14:00'],
            ['घर वापसी', 'Return Journey Home', null, '2027-03-16', '18:00'],
        ];
        foreach ($rows as $i => [$t, $te, $d, $date, $time]) {
            YatraSchedule::create(['title' => $t, 'title_en' => $te, 'destination' => $d, 'event_date' => $date, 'event_time' => $time, 'display_order' => $i + 1, 'status' => 'active']);
        }
    }

    private function destinations(): void
    {
        if (Destination::exists()) {
            return;
        }
        Destination::create([
            'title' => 'श्री माता पूर्णागिरि धाम', 'title_en' => 'Shri Mata Purnagiri Dhaam', 'slug' => 'shri-mata-purnagiri-dhaam', 'display_order' => 1,
            'tagline' => 'शक्तिपीठ — माँ पूर्णागिरि के पावन दर्शन',
            'description' => 'श्री माता पूर्णागिरि धाम उत्तराखंड के चंपावत जनपद में टनकपुर के निकट स्थित प्रसिद्ध शक्तिपीठ है, जहाँ प्रतिवर्ष बड़ी संख्या में श्रद्धालु माँ के दर्शन हेतु पहुँचते हैं।',
            'history' => "धार्मिक मान्यता के अनुसार यह स्थान देवी के शक्तिपीठों में गिना जाता है। मान्यता है कि यहाँ देवी सती की नाभि का अंश गिरा था।".self::NOTE,
            'significance' => "भक्तों की आस्था है कि माँ पूर्णागिरि के दरबार में सच्चे मन से की गई प्रार्थना पूर्ण होती है। यात्रा मार्ग श्रद्धा, भक्ति एवं सेवा का प्रतीक माना जाता है.".self::NOTE,
            'darshan_info' => 'दर्शन: 15 मार्च 2027, सुबह 4:30 बजे (यात्रा कार्यक्रम के अनुसार; परिवर्तन होने पर समिति सूचित करेगी)।',
            'instructions' => "पर्वतीय चढ़ाई हेतु आरामदायक जूते पहनें।\nभीड़ में बच्चों एवं बुजुर्गों का हाथ पकड़े रहें।\nमूल्यवान वस्तुएँ साथ न रखें।\nमंदिर परिसर में स्वच्छता एवं अनुशासन बनाए रखें।\nआवश्यक दवाइयाँ एवं पानी साथ रखें।",
            'travel_info' => 'यात्रा आयोजन समिति द्वारा निर्धारित वाहन से की जाएगी। प्रस्थान स्थल एवं बोर्डिंग विवरण टिकट पुष्टि के समय आयोजन समिति द्वारा बताया जाएगा।',
            'status' => 'active',
        ]);
        Destination::create([
            'title' => 'सिद्ध बाबा मंदिर – नेपाल', 'title_en' => 'Siddh Baba Mandir - Nepal', 'slug' => 'siddh-baba-mandir-nepal', 'display_order' => 2,
            'tagline' => 'नेपाल स्थित सिद्ध बाबा के पावन दर्शन',
            'description' => 'सिद्ध बाबा मंदिर नेपाल में स्थित है। परंपरा के अनुसार माँ पूर्णागिरि यात्रा के साथ श्रद्धालु सिद्ध बाबा के दर्शन भी करते हैं।',
            'history' => 'मंदिर से जुड़ी ऐतिहासिक जानकारी आयोजन समिति द्वारा सत्यापित स्रोतों से जोड़ी जाएगी।'.self::NOTE,
            'significance' => 'श्रद्धालु इसे पूर्णागिरि यात्रा का महत्वपूर्ण पड़ाव मानते हैं।'.self::NOTE,
            'darshan_info' => 'दर्शन: 16 मार्च 2027, सुबह 5:00 बजे (यात्रा कार्यक्रम के अनुसार)।',
            'instructions' => "सीमा क्षेत्र में सुरक्षा कर्मियों के निर्देशों का पालन करें।\nसमूह के साथ रहें एवं समय का ध्यान रखें।\nमंदिर की मर्यादा का सम्मान करें।",
            'travel_info' => 'भारत–नेपाल सीमा पार करने की प्रक्रिया यात्रा के दौरान आयोजन समिति के मार्गदर्शन में होगी। सीमा नियम बदल सकते हैं; कृपया यात्रा से पूर्व आधिकारिक रूप से सत्यापित करें।',
            'documents_info' => 'सीमा पार करने हेतु वैध फोटो पहचान पत्र साथ रखें। आवश्यक दस्तावेज़ों की अंतिम सूची आधिकारिक रूप से सत्यापित होने के बाद समिति द्वारा बताई जाएगी।',
            'status' => 'active',
        ]);
        Destination::create([
            'title' => 'गुरुद्वारा नानक मत्ता साहिब', 'title_en' => 'Gurudwara Nanak Matta Sahib', 'slug' => 'gurudwara-nanak-matta-sahib', 'display_order' => 3,
            'tagline' => 'गुरु नानक देव जी की पावन स्मृति',
            'description' => 'गुरुद्वारा नानक मत्ता साहिब उत्तराखंड के उधम सिंह नगर जनपद में स्थित सिख श्रद्धालुओं का प्रमुख तीर्थस्थल है।',
            'history' => 'सिख परंपरा के अनुसार श्री गुरु नानक देव जी अपनी यात्राओं के दौरान इस स्थान पर पधारे थे।'.self::NOTE,
            'significance' => "श्री गुरु नानक देव जी सिख धर्म के प्रथम गुरु हैं, जिन्होंने एक ओंकार, नाम जपना, किरत करना एवं वंड छकना का संदेश दिया।".self::NOTE,
            'darshan_info' => 'दर्शन: 16 मार्च 2027, दोपहर 2:00 बजे (यात्रा कार्यक्रम के अनुसार)।',
            'instructions' => "गुरुद्वारे में प्रवेश से पूर्व सिर ढकें एवं जूते निर्धारित स्थान पर उतारें।\nतंबाकू, शराब आदि का सेवन वर्जित है।\nलंगर एवं संगत की मर्यादा का पालन करें।",
            'travel_info' => 'यात्रा आयोजन समिति के वाहन द्वारा। विस्तृत जानकारी बोर्डिंग के समय दी जाएगी।',
            'status' => 'active',
        ]);

        foreach (['श्री माता पूर्णागिरि धाम', 'सिद्ध बाबा मंदिर – नेपाल', 'गुरुद्वारा नानक मत्ता साहिब'] as $i => $t) {
            Gallery::create(['title' => $t, 'image' => 'images/banner-'.['shri-mata-purnagiri-dhaam', 'siddh-baba-mandir-nepal', 'gurudwara-nanak-matta-sahib'][$i].'.svg', 'description' => 'नमूना चित्र — Admin Panel से वास्तविक फोटो अपलोड करें।', 'display_order' => $i, 'status' => 'active']);
        }
    }
}
