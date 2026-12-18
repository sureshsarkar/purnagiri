<?php

/*
 | Editable website text (Admin > Website Text).
 | key => [group, label, hindi default, english default (optional; falls back to Hindi)].
 | Views call ct('key'); an admin override (stored in the settings table) wins over the default here.
 */
return [
    'groups' => [
        'menu' => 'मेन्यू (ऊपर का मेन्यू)',
        'bottom' => 'मोबाइल का नीचे वाला बार',
        'home_hero' => 'होम पेज – ऊपर का बैनर',
        'home' => 'होम पेज – सेक्शन के शीर्षक',
        'pages' => 'अन्य पेज (कार्यक्रम, गैलरी, परिचय, तीर्थ)',
        'contact' => 'संपर्क पेज',
        'footer' => 'फ़ुटर (सबसे नीचे)',
    ],
    'texts' => [
        // ---- Menu ----
        'nav.home' => ['menu', 'होम', 'होम', 'Home'],
        'nav.about' => ['menu', 'यात्रा के बारे में', 'यात्रा के बारे में', 'About Yatra'],
        'nav.dest0' => ['menu', 'पहला तीर्थ', 'श्री माता पूर्णागिरि धाम', 'Shri Mata Purnagiri Dhaam'],
        'nav.dest1' => ['menu', 'दूसरा तीर्थ', 'सिद्ध बाबा मंदिर – नेपाल', 'Siddh Baba Mandir – Nepal'],
        'nav.dest2' => ['menu', 'तीसरा तीर्थ', 'गुरुद्वारा नानक मत्ता साहिब', 'Gurudwara Nanak Matta Sahib'],
        'nav.schedule' => ['menu', 'यात्रा कार्यक्रम', 'यात्रा कार्यक्रम', 'Yatra Schedule'],
        'nav.book' => ['menu', 'टिकट बुक बटन', 'यात्रा टिकट बुक करें', 'Book Yatra Ticket'],
        'nav.status' => ['menu', 'बुकिंग स्थिति', 'बुकिंग की स्थिति देखें', 'Check Booking Status'],
        'nav.gallery' => ['menu', 'फोटो गैलरी', 'फोटो गैलरी', 'Photo Gallery'],
        'nav.contact' => ['menu', 'संपर्क', 'संपर्क करें', 'Contact Us'],
        'nav.admin' => ['menu', 'एडमिन लॉगिन', 'एडमिन लॉगिन', 'Admin Login'],
        'top.bar' => ['menu', 'सबसे ऊपर की पट्टी (नाम से पहले)', '🙏 जय माता दी 🙏', '🙏 Jai Mata Di 🙏'],

        // ---- Mobile bottom bar ----
        'bn.home' => ['bottom', 'होम', 'होम', 'Home'],
        'bn.schedule' => ['bottom', 'कार्यक्रम', 'कार्यक्रम', 'Schedule'],
        'bn.book' => ['bottom', 'टिकट बुक', 'टिकट बुक', 'Book'],
        'bn.status' => ['bottom', 'स्थिति', 'स्थिति', 'Status'],
        'bn.more' => ['bottom', 'और', 'और', 'More'],

        // ---- Home hero ----
        'home.jmd' => ['home_hero', 'बड़ा "जय माता दी"', '🙏 जय माता दी 🙏', '🙏 Jai Mata Di 🙏'],
        'home.btn_book' => ['home_hero', 'पहला बटन', '🎫 अभी यात्रा टिकट बुक करें', '🎫 Book Your Yatra Ticket'],
        'home.btn_details' => ['home_hero', 'दूसरा बटन', 'यात्रा का विवरण देखें', 'View Yatra Details'],
        'home.btn_install' => ['home_hero', 'ऐप इंस्टॉल बटन', '📲 मोबाइल ऐप इंस्टॉल करें', '📲 Install Mobile App'],
        'home.closed' => ['home_hero', 'बुकिंग बंद संदेश', 'वर्तमान में बुकिंग बंद है।', 'Bookings are currently closed.'],
        'home.seats_left' => ['home_hero', 'शेष सीटें (लेबल)', 'शेष सीटें:', 'Seats left:'],
        'home.countdown_title' => ['home_hero', 'काउंटडाउन शीर्षक', 'यात्रा प्रस्थान में शेष समय', 'Time left for departure'],
        'home.cd_d' => ['home_hero', 'काउंटडाउन – दिन', 'दिन', 'Days'],
        'home.cd_h' => ['home_hero', 'काउंटडाउन – घंटे', 'घंटे', 'Hours'],
        'home.cd_m' => ['home_hero', 'काउंटडाउन – मिनट', 'मिनट', 'Minutes'],
        'home.cd_s' => ['home_hero', 'काउंटडाउन – सेकंड', 'सेकंड', 'Seconds'],
        'home.over' => ['home_hero', 'यात्रा शुरू होने के बाद का संदेश', 'यात्रा प्रारंभ हो चुकी है — जय माता दी!', 'The Yatra has begun — Jai Mata Di!'],

        // ---- Home sections ----
        'home.welcome_title' => ['home', 'स्वागत शीर्षक', 'स्वागत है, माता रानी के भक्तों', 'Welcome, devotees of Mata Rani'],
        'home.welcome_jmd' => ['home', 'स्वागत के नीचे जयकारा', 'जय माता दी।', 'Jai Mata Di.'],
        'home.dest_title' => ['home', 'तीर्थ दर्शन शीर्षक', 'तीन पावन तीर्थ दर्शन', 'Three sacred pilgrimages'],
        'home.dest_more' => ['home', 'तीर्थ कार्ड का लिंक', 'विवरण देखें', 'View details'],
        'home.sched_title' => ['home', 'कार्यक्रम शीर्षक', 'यात्रा कार्यक्रम', 'Yatra Schedule'],
        'home.sched_more' => ['home', 'कार्यक्रम बटन', 'पूरा कार्यक्रम देखें', 'View full schedule'],
        'home.about_title' => ['home', 'यात्रा के बारे में शीर्षक', 'यात्रा के बारे में', 'About the Yatra'],
        'home.about_more' => ['home', 'और पढ़ें लिंक', 'और पढ़ें →', 'Read more →'],
        'home.instr_title' => ['home', 'निर्देश शीर्षक', 'यात्रियों हेतु आवश्यक निर्देश', 'Important instructions for passengers'],
        'home.cta_title' => ['home', 'टिकट सेक्शन शीर्षक', 'अपना यात्रा टिकट अभी प्राप्त करें', 'Get your Yatra ticket now'],
        'home.cta_text' => ['home', 'टिकट सेक्शन विवरण', 'सरल फॉर्म भरें — कोई अकाउंट या ऑनलाइन भुगतान आवश्यक नहीं। समिति आपसे स्वयं संपर्क करेगी।', 'Fill a simple form — no account or online payment needed. The committee will contact you.'],
        'home.fee_label' => ['home', 'शुल्क (शुरू का शब्द)', 'यात्रा शुल्क:', 'Yatra fee:'],
        'home.fee_suffix' => ['home', 'शुल्क (अंत का शब्द)', 'प्रति यात्री', 'per passenger'],
        'home.cta_book' => ['home', 'टिकट बुक बटन', 'यात्रा टिकट बुक करें', 'Book Yatra Ticket'],
        'home.cta_status' => ['home', 'स्थिति देखें बटन', 'बुकिंग की स्थिति देखें', 'Check Booking Status'],
        'home.gallery_title' => ['home', 'गैलरी शीर्षक', 'फोटो गैलरी', 'Photo Gallery'],
        'home.gallery_more' => ['home', 'गैलरी बटन', 'सभी फोटो देखें', 'View all photos'],
        'home.faq_title' => ['home', 'FAQ शीर्षक', 'अक्सर पूछे जाने वाले प्रश्न', 'Frequently asked questions'],
        'home.contact_title' => ['home', 'आयोजक संपर्क शीर्षक', 'आयोजक से संपर्क करें', 'Contact the organizer'],

        // ---- Other pages ----
        'ph.jmd' => ['pages', 'हर पेज के ऊपर जयकारा', '🙏 जय माता दी 🙏', '🙏 Jai Mata Di 🙏'],
        'about.title' => ['pages', 'परिचय पेज – शीर्षक', 'यात्रा के बारे में', 'About Yatra'],
        'about.sub' => ['pages', 'परिचय पेज – उपशीर्षक', 'जय माता दी', 'Jai Mata Di'],
        'about.places' => ['pages', 'परिचय पेज – पावन स्थल शीर्षक', 'यात्रा के पावन स्थल', 'Sacred places of the Yatra'],
        'about.book' => ['pages', 'परिचय पेज – बटन', 'अभी यात्रा टिकट बुक करें', 'Book Your Yatra Ticket'],
        'sched.title' => ['pages', 'कार्यक्रम पेज – शीर्षक', 'यात्रा कार्यक्रम', 'Yatra Schedule'],
        'sched.depart' => ['pages', 'कार्यक्रम पेज – प्रस्थान (लेबल)', 'प्रस्थान: ', 'Departure: '],
        'sched.th_event' => ['pages', 'तालिका – कार्यक्रम', 'कार्यक्रम', 'Event'],
        'sched.th_date' => ['pages', 'तालिका – तिथि', 'तिथि', 'Date'],
        'sched.th_time' => ['pages', 'तालिका – समय', 'समय', 'Time'],
        'sched.note' => ['pages', 'कार्यक्रम के नीचे सूचना', '* कार्यक्रम में परिवर्तन होने पर आयोजन समिति द्वारा सूचित किया जाएगा।', '* The organizing committee will inform you of any change in the schedule.'],
        'sched.book' => ['pages', 'कार्यक्रम पेज – बटन', 'यात्रा टिकट बुक करें', 'Book Yatra Ticket'],
        'sched.empty' => ['pages', 'कार्यक्रम खाली होने पर', 'यात्रा कार्यक्रम शीघ्र जारी किया जाएगा।', 'The Yatra schedule will be announced soon.'],
        'gallery.title' => ['pages', 'गैलरी पेज – शीर्षक', 'फोटो गैलरी', 'Photo Gallery'],
        'gallery.empty' => ['pages', 'गैलरी खाली होने पर', 'फोटो शीघ्र जोड़ी जाएंगी।', 'Photos will be added soon.'],
        'dest.sched_title' => ['pages', 'तीर्थ पेज – कार्यक्रम शीर्षक', 'यात्रा कार्यक्रम में दर्शन', 'Darshan in the Yatra schedule'],
        'dest.info_title' => ['pages', 'तीर्थ पेज – जानकारी शीर्षक', 'श्रद्धालुओं हेतु आवश्यक जानकारी', 'Important information for devotees'],
        'dest.book' => ['pages', 'तीर्थ पेज – बटन', '🎫 अभी यात्रा टिकट बुक करें', '🎫 Book Your Yatra Ticket'],

        // ---- Contact page ----
        'contact.title' => ['contact', 'संपर्क पेज – शीर्षक', 'संपर्क करें', 'Contact Us'],
        'contact.sub' => ['contact', 'संपर्क पेज – उपशीर्षक', 'आयोजन समिति', 'Organizing Committee'],
        'contact.main' => ['contact', 'मुख्य संपर्क (जब नाम न हो)', 'मुख्य संपर्क', 'Main contact'],
        'contact.other' => ['contact', 'अन्य संपर्क (जब नाम न हो)', 'संपर्क', 'Contact'],
        'contact.email' => ['contact', 'ईमेल (लेबल)', 'ईमेल', 'Email'],
        'contact.office' => ['contact', 'कार्यालय का पता (लेबल)', 'कार्यालय का पता', 'Office address'],
        'contact.jmd' => ['contact', 'पेज के नीचे जयकारा', 'जय माता दी 🙏', 'Jai Mata Di 🙏'],

        // ---- Footer ----
        'foot.jmd' => ['footer', 'फ़ुटर जयकारा', 'जय माता दी 🙏', 'Jai Mata Di 🙏'],
        'foot.links' => ['footer', 'उपयोगी लिंक शीर्षक', 'उपयोगी लिंक', 'Useful links'],
        'foot.install' => ['footer', 'ऐप इंस्टॉल लिंक', '📲 ऐप इंस्टॉल करें', '📲 Install App'],
        'foot.terms' => ['footer', 'नियम एवं शर्तें', 'नियम एवं शर्तें', 'Terms & Conditions'],
        'foot.privacy' => ['footer', 'गोपनीयता नीति', 'गोपनीयता नीति', 'Privacy Policy'],
        'foot.contact' => ['footer', 'संपर्क शीर्षक', 'संपर्क करें', 'Contact'],
    ],
];
