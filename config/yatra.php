<?php

return [
    'token_prefix' => 'PGY2027-',
    'receipt_prefix' => 'RCP2027-',

    // true = passengers can look up status with the token alone (limited, masked view; no downloads).
    // false = token + mobile + OTP (full view). Set STATUS_TOKEN_ONLY in .env.
    'status_token_only' => (bool) env('STATUS_TOKEN_ONLY', true),

    'booking_statuses' => [
        'registered' => 'Registered',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
        'completed' => 'Yatra Completed',
    ],
    'payment_statuses' => [
        'pending' => 'Pending',
        'partial' => 'Partially Paid',
        'paid' => 'Paid',
        'refunded' => 'Refunded',
    ],
    'payment_methods' => [
        'cash' => 'Cash',
        'upi' => 'Manual UPI',
        'bank' => 'Bank Transfer',
        'other' => 'Other',
    ],
    'genders' => ['male' => 'Male', 'female' => 'Female'],
    'identity_types' => [
        'aadhaar' => 'Aadhaar Card',
    ],

    // Defaults for the key/value `settings` table (editable in Admin > Website Settings).
    'defaults' => [
        'site_name' => 'श्री माता पूर्णागिरि धाम यात्रा 2027',
        'site_name_en' => 'SHRI MATA PURNAGIRI DHAAM YATRA 2027',
        'org_name' => 'श्री माता पूर्णागिरि यात्रा आयोजन समिति',
        'org_name_en' => 'Shri Mata Purnagiri Yatra Organizing Committee',
        'logo' => '',
        'banner' => '',
        'hero_image' => '',
        'hero_image_mobile' => '',
        'hero_overlay' => '35',
        'site_texts' => '',
        // Developer credit (footer line, install-page card, /developer page). Editable in Website Settings.
        'dev_credit_enabled' => '1',
        'dev_name' => 'Suresh Sarkar',
        'dev_title' => 'Web & App Developer (Freelance)',
        'dev_whatsapp' => '919511060074',
        'dev_tagline' => 'आपकी अपनी वेबसाइट या मोबाइल ऐप — सरल, तेज़ और सुरक्षित।',
        'dev_services' => "वेबसाइट एवं ऑनलाइन बुकिंग / रजिस्ट्रेशन सिस्टम\nमोबाइल ऐप (PWA / Android)\nएडमिन पैनल, पेमेंट एवं रिपोर्ट मैनेजमेंट\nPDF टिकट, रसीद एवं ID कार्ड\nव्यापार, संस्था और धार्मिक आयोजनों के लिए कस्टम सॉफ़्टवेयर",
        'departure_date' => '2027-03-13',
        'departure_time' => '16:00',
        'return_date' => '2027-03-16',
        'ticket_price' => '0',
        'seat_limit' => '0',           // 0 = unlimited
        'bookings_enabled' => '1',
        'organizer_name' => 'आयोजन समिति',
        'organizer_mobile' => '9999999999',
        'extra_contacts' => '',        // more phone numbers for the Contact page, one per line: "Name - 9876543210"
        'whatsapp_number' => '919999999999',
        'email' => 'info@example.com',
        'office_address' => 'कार्यालय का पता यहाँ दर्ज करें',
        'hero_title' => 'श्री माता पूर्णागिरि धाम यात्रा 2027',
        'hero_subtitle' => 'माँ पूर्णागिरि के पावन दर्शन हेतु भव्य धार्मिक यात्रा',
        'welcome_text' => "समस्त माता रानी के भक्तों को यह जानकर अति प्रसन्नता होगी कि हम सब प्रति वर्ष की भाँति इस वर्ष भी श्री माता पूर्णागिरि धाम यात्रा करने जा रहे हैं।\n\nअतः आप में से जो भी भक्त इस पावन यात्रा में शामिल होना चाहते हैं, वे जल्द से जल्द अपना यात्रा टिकट प्राप्त करें।",
        'about_text' => "यह यात्रा श्रद्धालुओं के लिए श्री माता पूर्णागिरि धाम, सिद्ध बाबा मंदिर (नेपाल) तथा गुरुद्वारा नानक मत्ता साहिब के दर्शन हेतु आयोजित की जाती है।\n\nयात्रा का पूरा विवरण, तिथि एवं समय आयोजन समिति द्वारा समय-समय पर अपडेट किया जा सकता है।",
        'instructions' => "समय पर निर्धारित स्थान पर पहुँचें।\nअपना यात्रा टोकन (टिकट) साथ रखें।\nएक वैध फोटो पहचान पत्र साथ रखें।\nबुजुर्गों एवं बच्चों का विशेष ध्यान रखें।\nयात्रा के दौरान शांति एवं अनुशासन बनाए रखें।\nआवश्यक दवाइयाँ एवं निजी सामान साथ रखें।",
        'faqs' => '[{"q":"यात्रा टिकट कैसे बुक करें?","a":"\'यात्रा टिकट बुक करें\' पर क्लिक करें, फॉर्म भरें और जमा करें। आपको एक टोकन नंबर मिलेगा।"},{"q":"भुगतान कैसे करना है?","a":"ऑनलाइन भुगतान नहीं लिया जाता। आयोजन समिति आपसे आपके मोबाइल नंबर पर संपर्क करके भुगतान प्राप्त करेगी।"},{"q":"क्या एक ही मोबाइल से परिवार के कई सदस्य पंजीकरण कर सकते हैं?","a":"जी हाँ, एक ही मोबाइल नंबर से परिवार के कई सदस्य अलग-अलग पंजीकरण कर सकते हैं।"},{"q":"बुकिंग की स्थिति कैसे देखें?","a":"\'बुकिंग की स्थिति देखें\' पेज पर अपना टोकन नंबर एवं पंजीकृत मोबाइल नंबर दर्ज करें।"}]',
        'terms' => "1. यह पंजीकरण टिकट केवल पंजीकरण का प्रमाण है; यात्रा की अंतिम पुष्टि आयोजन समिति द्वारा की जाती है।\n2. यात्रा शुल्क का भुगतान आयोजन समिति को ऑफलाइन किया जाएगा।\n3. रद्दीकरण/धनवापसी की शर्तें आयोजन समिति द्वारा तय की जाएंगी।\n4. आयोजन समिति आवश्यकतानुसार कार्यक्रम में परिवर्तन कर सकती है।",
        'privacy' => "हम केवल यात्रा पंजीकरण एवं संपर्क के उद्देश्य से आपकी जानकारी एकत्र करते हैं।\nआपकी जानकारी सुरक्षित रखी जाती है और किसी तृतीय पक्ष को नहीं बेची या साझा की जाती।\nपहचान पत्र (यदि एकत्र किया जाए) एन्क्रिप्टेड/निजी रूप से संग्रहीत होता है और केवल अधिकृत व्यवस्थापक ही देख सकते हैं।\nआप अपने डेटा को हटवाने के लिए आयोजन समिति से संपर्क कर सकते हैं। यात्रा समाप्ति के बाद निर्धारित अवधि में डेटा हटा दिया जाता है।",
        'footer_text' => 'जय माता दी 🙏 | सर्वाधिकार सुरक्षित',
        'ticket_notes' => 'कृपया यात्रा के समय यह टिकट एवं एक वैध फोटो पहचान पत्र साथ रखें।',
        'receipt_notes' => 'यह रसीद प्राप्त भुगतान की पुष्टि है। कृपया सुरक्षित रखें।',
        'ticket_accent' => '#d9531e',
        'receipt_accent' => '#7f1d1d',
        'collect_identity' => '0',        // Aadhaar / ID collection OFF by default
        'identity_required' => '1',       // when collection is ON, is the upload mandatory?
        'identity_allow_aadhaar_number' => '1',
        'retention_days' => '180',        // days after Yatra return date before documents are purged
    ],
];
