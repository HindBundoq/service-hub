@php($assistantRole = auth()->user()?->role ?? 'guest')
@php($assistantGreeting = match ($assistantRole) {
    'customer' => 'أهلاً 👋 أنا فنّي الذكي، مساعدك في صلّحها. كيف بقدر أساعدك؟ بقدر أتابع حجوزاتك كمان.',
    'vendor' => 'أهلاً 👋 أنا فنّي الذكي، مساعدك في صلّحها. بقدر أساعدك بطلباتك وخدماتك. كيف بقدر أساعدك؟',
    'admin' => 'أهلاً 👋 أنا فنّي الذكي، مساعدك في صلّحها. بقدر أساعدك بمعلومات الخدمات ومتابعة الحجوزات. كيف بقدر أساعدك؟',
    default => 'أهلاً 👋 أنا فنّي الذكي، مساعدك في صلّحها. كيف بقدر أساعدك؟',
})
<div class="sallouh" data-sallouh data-assistant-url="{{ route('maintenance.assistant') }}" data-role="{{ $assistantRole }}" dir="rtl">
    <div class="sallouh__mascot" data-sallouh-mascot>
        <div class="sallouh__bubble" data-sallouh-bubble aria-hidden="true"></div>
        <button class="sallouh__open" type="button" data-sallouh-open aria-label="افتح محادثة فنّي الذكي" aria-controls="sallouh-chat" aria-expanded="false">
        <svg class="sallouh__svg" data-sallouh-svg data-state="idle" viewBox="0 0 240 290" width="130" height="157" aria-hidden="true" focusable="false">
            <g class="s-ch">
                <polygon class="s-beam" points="120,84 30,230 85,245" fill="#FFD21F"/>
                <rect class="s-legL" x="102" y="226" width="15" height="34" rx="6" fill="#202124"/>
                <rect class="s-legR" x="123" y="226" width="15" height="34" rx="6" fill="#202124"/>
                <rect x="96" y="256" width="24" height="12" rx="6" fill="#FFD21F"/>
                <rect x="120" y="256" width="24" height="12" rx="6" fill="#FFD21F"/>
                <rect x="84" y="152" width="72" height="84" rx="20" fill="#202124"/>
                <rect x="104" y="176" width="32" height="24" rx="5" fill="#2C2E33"/>
                <rect x="112" y="182" width="16" height="4" rx="2" fill="#FFD21F"/>
                <g><rect x="146" y="162" width="14" height="48" rx="7" fill="#202124" transform="rotate(-10 153 166)"/><circle cx="160" cy="210" r="9" fill="#F2C9A0"/></g>
                <g class="s-head">
                    <circle cx="120" cy="112" r="42" fill="#F2C9A0"/>
                    <path d="M74 104 a46 46 0 0 1 92 0 z" fill="#FFD21F"/>
                    <rect x="68" y="99" width="104" height="10" rx="5" fill="#F2C200"/>
                    <rect x="116" y="62" width="8" height="36" rx="4" fill="#F2C200"/>
                    <circle class="s-lamp" cx="120" cy="84" r="7" stroke="#202124" stroke-width="2"/>
                    <g class="s-f e-open"><g class="s-pup"><ellipse cx="105" cy="118" rx="5.5" ry="7" fill="#202124"/><ellipse cx="135" cy="118" rx="5.5" ry="7" fill="#202124"/><circle cx="107" cy="115" r="1.8" fill="#fff"/><circle cx="137" cy="115" r="1.8" fill="#fff"/></g></g>
                    <g class="s-f e-happy" fill="none" stroke="#202124" stroke-width="3.5" stroke-linecap="round"><path d="M98 120 Q105 111 112 120"/><path d="M128 120 Q135 111 142 120"/></g>
                    <g class="s-f e-focus"><g class="s-foc"><ellipse cx="105" cy="120" rx="5" ry="4" fill="#202124"/><ellipse cx="135" cy="120" rx="5" ry="4" fill="#202124"/></g><path d="M98 115 L112 117 M128 117 L142 115" stroke="#E8B98E" stroke-width="5" stroke-linecap="round"/></g>
                    <g fill="none" stroke="#202124" stroke-width="3" stroke-linecap="round">
                        <g class="s-f b-neu"><path d="M97 104 Q105 100 113 104"/><path d="M127 104 Q135 100 143 104"/></g>
                        <g class="s-f b-up"><path d="M97 99 Q105 93 113 99"/><path d="M127 99 Q135 93 143 99"/></g>
                        <g class="s-f b-one"><path d="M97 97 Q105 91 113 98"/><path d="M127 105 L143 105"/></g>
                        <g class="s-f b-knit"><path d="M97 101 L113 106"/><path d="M127 106 L143 101"/></g>
                        <g class="s-f b-conf"><path d="M97 98 L113 101"/><path d="M127 103 L143 107"/></g>
                        <g class="s-f b-sorry"><path d="M97 105 L113 100"/><path d="M127 100 L143 105"/></g>
                        <path class="s-f m-smile" d="M110 132 Q120 140 130 132"/>
                        <path class="s-f m-pond" d="M113 135 L128 131"/>
                        <path class="s-f m-tight" d="M114 135 L126 135"/>
                        <path class="s-f m-wavy" d="M107 135 q4 -4 8 0 t8 0 t8 0"/>
                        <path class="s-f m-sml" d="M112 134 Q120 138 128 134"/>
                        <path class="s-f m-down" d="M110 138 Q120 131 130 138"/>
                    </g>
                    <circle class="s-f m-o" cx="120" cy="135" r="4.5" fill="#202124"/>
                    <path class="s-f m-open" d="M107 130 Q120 150 133 130 Z" fill="#202124"/>
                    <g class="s-f blush" fill="#F0A98C"><ellipse cx="96" cy="130" rx="6" ry="4"/><ellipse cx="144" cy="130" rx="6" ry="4"/></g>
                    <path class="s-f sweat" d="M154 104 q5 8 0 12 q-5 -4 0 -12z" fill="#85B7EB"/>
                </g>
                <g class="s-armR">
                    <rect x="84" y="166" width="14" height="48" rx="7" fill="#202124"/>
                    <circle cx="91" cy="216" r="9" fill="#F2C9A0"/>
                    <g class="s-wr"><rect x="88" y="216" width="6" height="30" rx="3" fill="#9AA0A6"/><path d="M83 246 a9 9 0 1 0 16 0 l-4 0 l0 6 l-8 0 l0 -6 z" fill="#9AA0A6"/></g>
                    <g class="s-tool" aria-hidden="true" fill="none" stroke="#FFD21F" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M91 248 L104 262"/>
                        <path d="M99 257 L105 251 L111 257 L105 263"/>
                    </g>
                    <g class="s-sparks" aria-hidden="true" stroke="#FFD21F" stroke-width="2.5" stroke-linecap="round">
                        <path d="M112 245 L116 241"/><path d="M116 251 L121 251"/><path d="M111 257 L115 261"/>
                    </g>
                </g>
            </g>
        </svg>
        </button>
    </div>
    <section class="sallouh__chat" id="sallouh-chat" aria-labelledby="sallouh-chat-title" data-sallouh-chat hidden>
        <header class="sallouh__chat-header">
            <strong id="sallouh-chat-title">فنّي الذكي · مساعدك في صلّحها</strong>
            <button class="sallouh__reset" type="button" data-sallouh-reset hidden>سؤال ثاني</button>
            <button class="sallouh__close" type="button" data-sallouh-close aria-label="أغلق محادثة فنّي الذكي">×</button>
        </header>
        <ul class="sallouh__messages" data-sallouh-messages aria-label="رسائل المحادثة" aria-live="polite">
            <li class="sallouh__message">{{ $assistantGreeting }}</li>
        </ul>
        <div class="sallouh__quick-replies" data-sallouh-quick-replies aria-label="اقتراحات سريعة">
            @if($assistantRole === 'vendor')
                <button type="button" data-sallouh-suggestion="كيف أتابع طلبات الحجز؟">طلبات الحجوزات</button>
                <button type="button" data-sallouh-suggestion="كيف أدير خدماتي وعروضي؟">إدارة خدماتي</button>
                <button type="button" data-sallouh-suggestion="كيف أتابع حالة الحجز؟">متابعة حجز</button>
            @elseif($assistantRole === 'admin')
                <button type="button" data-sallouh-suggestion="كيف أتابع حالة الحجز؟">متابعة حجز</button>
                <button type="button" data-sallouh-suggestion="طلبات الفنيين">طلبات الفنيين</button>
                <button type="button" data-sallouh-suggestion="كم أسعار الخدمات؟">أسعار الخدمات</button>
            @elseif($assistantRole === 'customer')
                <button type="button" data-sallouh-suggestion="كيف أتابع حجزي؟">متابعة حجزي</button>
                <button type="button" data-sallouh-suggestion="كم سعر خدمة الكهرباء؟">أسعار الخدمات</button>
                <button type="button" data-sallouh-suggestion="كيف أقدم اعتراض على الخدمة؟">الاسترجاع والاعتراض</button>
            @else
                <button type="button" data-sallouh-suggestion="كيف أختار فني مناسب؟">اختيار فني</button>
                <button type="button" data-sallouh-suggestion="شو الخدمات المتاحة؟">الخدمات المتاحة</button>
                <button type="button" data-sallouh-suggestion="شو سياسة الاسترجاع؟">سياسة الاسترجاع</button>
            @endif
        </div>
        <p class="sallouh__typing" role="status" data-sallouh-typing hidden>فنّي الذكي عم بفكّر…</p>
        <form class="sallouh__form" method="POST" data-sallouh-form>
            @csrf
            <input type="text" name="problem" maxlength="500" required autocomplete="off" aria-label="وصف المشكلة" placeholder="احكيلي شو العطل">
            <button class="btn btn-yellow btn-sm" type="submit">إرسال</button>
        </form>
    </section>
</div>
