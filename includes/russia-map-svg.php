<?php
/**
 * Чистая векторная SVG-карта федеральных округов России (viewBox 0 0 820 372)
 * Адаптируется под светлую и тёмную глобальную тему сайта без запечённых растровых подписей.
 */
?>
<svg class="contacts-russia-svg" viewBox="0 0 820 372" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="ruDistrictLight" x1="40" y1="70" x2="260" y2="290" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#d7e9ff"/>
            <stop offset="100%" stop-color="#bedbff"/>
        </linearGradient>
        <linearGradient id="ruDistrictMid" x1="160" y1="60" x2="420" y2="310" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#8ec2ff"/>
            <stop offset="100%" stop-color="#60a7fb"/>
        </linearGradient>
        <linearGradient id="ruDistrictActive" x1="210" y1="100" x2="540" y2="335" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#58a6ff"/>
            <stop offset="55%" stop-color="#3790f6"/>
            <stop offset="100%" stop-color="#267de5"/>
        </linearGradient>
        <linearGradient id="ruDistrictEast" x1="470" y1="45" x2="775" y2="320" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#98c8ff"/>
            <stop offset="100%" stop-color="#6eb0fa"/>
        </linearGradient>
    </defs>

    <g class="ru-map-regions" stroke="#f2f8ff" stroke-width="1.3" stroke-linejoin="round">
        <!-- Калининградская область -->
        <path class="ru-reg ru-reg--active" fill="url(#ruDistrictActive)"
              d="M44 108 L56 104 L61 111 L53 118 L43 115 Z"/>

        <!-- Северо-Западный ФО (включая Кольский п-ов и Карелию) -->
        <path class="ru-reg ru-reg--light" fill="url(#ruDistrictLight)"
              d="M84 86 L94 64 L106 44 L126 36 L144 43 L149 56 L133 65 L125 74 L139 78 L158 70 L182 65 L206 68 L224 75 L234 89 L222 108 L205 117 L186 123 L164 126 L142 124 L122 128 L103 122 L88 112 L79 99 Z"/>

        <!-- Новая Земля -->
        <path class="ru-reg ru-reg--mid" fill="url(#ruDistrictMid)"
              d="M214 36 L228 24 L245 20 L251 27 L237 37 L224 52 L215 62 L208 56 L214 44 Z"/>

        <!-- Центральный ФО -->
        <path class="ru-reg ru-reg--mid" fill="url(#ruDistrictMid)"
              d="M78 126 L103 122 L122 128 L142 124 L156 138 L154 158 L141 174 L123 183 L103 182 L86 171 L74 155 L72 139 Z"/>

        <!-- Южный и Северо-Кавказский ФО -->
        <path class="ru-reg ru-reg--light" fill="url(#ruDistrictLight)"
              d="M62 186 L76 174 L86 171 L103 182 L123 183 L134 196 L138 216 L132 238 L122 256 L108 263 L93 252 L82 235 L73 221 L58 214 L55 199 Z"/>

        <!-- Приволжский ФО -->
        <path class="ru-reg ru-reg--active" fill="url(#ruDistrictActive)"
              d="M142 124 L164 126 L186 123 L205 117 L216 134 L222 158 L218 184 L208 208 L192 224 L172 229 L153 221 L138 216 L134 196 L123 183 L141 174 L154 158 L156 138 Z"/>

        <!-- Уральский ФО (включая Ямал и ХМАО) -->
        <path class="ru-reg ru-reg--active" fill="url(#ruDistrictActive)"
              d="M224 75 L242 66 L254 52 L265 55 L268 74 L277 62 L288 66 L294 86 L306 108 L312 138 L309 172 L302 204 L286 226 L264 236 L242 238 L222 228 L208 208 L218 184 L222 158 L216 134 L205 117 L222 108 L234 89 Z"/>

        <!-- Северная Земля -->
        <path class="ru-reg ru-reg--mid" fill="url(#ruDistrictMid)"
              d="M388 18 L404 15 L414 23 L401 30 L387 26 Z M418 27 L431 25 L436 33 L423 36 Z"/>

        <!-- Сибирский ФО (Таймыр, Западная и Восточная Сибирь, Прибайкалье) -->
        <path class="ru-reg ru-reg--active" fill="url(#ruDistrictActive)"
              d="M288 66 L314 62 L338 48 L366 34 L396 32 L422 40 L444 54 L462 68 L472 96 L482 132 L494 168 L504 206 L508 244 L496 278 L476 298 L452 308 L428 318 L404 316 L384 302 L364 306 L342 294 L322 276 L298 268 L276 256 L264 236 L286 226 L302 204 L309 172 L312 138 L306 108 L294 86 Z"/>

        <!-- Внутренние контуры регионов Западной и Восточной Сибири для детализации -->
        <path fill="none" stroke="#e8f3ff" stroke-opacity="0.7" stroke-width="1"
              d="M309 172 L352 178 L378 206 L384 302 M396 32 L392 128 L416 186 L428 318 M302 204 L344 222 L364 258"/>

        <!-- Озеро Байкал -->
        <path fill="#e7f3ff" stroke="#ffffff" stroke-width="0.9"
              d="M446 258 C452 266 454 278 446 291 C441 296 436 294 439 285 C443 276 442 265 446 258 Z"/>

        <!-- Новосибирские острова и о. Врангеля -->
        <path class="ru-reg ru-reg--east" fill="url(#ruDistrictEast)"
              d="M542 26 L562 22 L572 30 L554 36 Z M714 42 L726 40 L729 47 L716 49 Z"/>

        <!-- Дальневосточный ФО (Якутия, Колыма, Чукотка, Камчатка, Приамурье, Приморье) -->
        <path class="ru-reg ru-reg--east" fill="url(#ruDistrictEast)"
              d="M462 68 L492 58 L526 52 L564 56 L604 52 L646 56 L688 54 L728 60 L764 72 L782 86 L772 104 L752 112 L732 118 L724 134 L738 148 L748 172 L754 202 L744 234 L732 252 L724 236 L718 206 L712 178 L694 166 L672 178 L654 198 L644 224 L652 250 L648 278 L636 312 L622 328 L612 314 L614 288 L596 276 L572 282 L548 292 L524 286 L508 268 L508 244 L504 206 L494 168 L482 132 L472 96 Z"/>

        <!-- Внутренние контуры Якутии / Хабаровского края / Амурской области -->
        <path fill="none" stroke="#eef6ff" stroke-opacity="0.72" stroke-width="1"
              d="M604 52 L596 146 L584 208 L596 276 M504 206 L554 214 L584 208 L644 224"/>

        <!-- Остров Сахалин -->
        <path class="ru-reg ru-reg--active" fill="url(#ruDistrictActive)"
              d="M666 232 L674 235 L679 258 L682 284 L675 302 L667 296 L669 272 L664 248 Z"/>
    </g>
</svg>
