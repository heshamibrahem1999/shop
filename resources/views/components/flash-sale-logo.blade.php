@props([
    'title' => 'Flash Sale',
])

@php
    $uid = str_replace('-', '', (string) \Illuminate\Support\Str::uuid());

    $titleId = "flash-sale-title-{$uid}";
    $goldId = "flash-sale-gold-{$uid}";
    $boltMainId = "flash-sale-bolt-main-{$uid}";
    $boltSideId = "flash-sale-bolt-side-{$uid}";
    $boltLowerId = "flash-sale-bolt-lower-{$uid}";
    $boltGlossId = "flash-sale-bolt-gloss-{$uid}";
    $boltHotspotId = "flash-sale-bolt-hotspot-{$uid}";
    $boltClipId = "flash-sale-bolt-clip-{$uid}";
    $boltShadowId = "flash-sale-bolt-shadow-{$uid}";
@endphp

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 1536 768"
    width="100%"
    style="display:block;max-width:100%;height:auto"
    role="img"
    aria-labelledby="{{ $titleId }}"
    focusable="false"
    {{ $attributes->merge(['class' => 'block h-auto w-full']) }}
>
    <title id="{{ $titleId }}">{{ $title }}</title>

    <defs>
        <linearGradient id="{{ $goldId }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="var(--flash-sale-gold-top, #FFD91A)"/>
            <stop offset="48%" stop-color="var(--flash-sale-gold-middle, #FFC000)"/>
            <stop offset="100%" stop-color="var(--flash-sale-gold-bottom, #F1A000)"/>
        </linearGradient>

        <linearGradient id="{{ $boltMainId }}" x1="0.08" y1="0.02" x2="0.88" y2="0.98">
            <stop offset="0%" stop-color="#FFF94A"/>
            <stop offset="30%" stop-color="#FFF000"/>
            <stop offset="68%" stop-color="#FFE000"/>
            <stop offset="100%" stop-color="#FFB900"/>
        </linearGradient>

        <linearGradient id="{{ $boltSideId }}" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#FFC900"/>
            <stop offset="55%" stop-color="#F28A00"/>
            <stop offset="100%" stop-color="#B94C00"/>
        </linearGradient>

        <linearGradient id="{{ $boltLowerId }}" x1="0" y1="0" x2="1" y2="0.8">
            <stop offset="0%" stop-color="#FFB000"/>
            <stop offset="55%" stop-color="#F47A00"/>
            <stop offset="100%" stop-color="#A93E00"/>
        </linearGradient>

        <linearGradient id="{{ $boltGlossId }}" x1="0" y1="0" x2="0.9" y2="1">
            <stop offset="0%" stop-color="#FFFFFF" stop-opacity=".42"/>
            <stop offset="38%" stop-color="#FFFCA0" stop-opacity=".20"/>
            <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0"/>
        </linearGradient>

        <radialGradient id="{{ $boltHotspotId }}" cx="30%" cy="24%" r="70%">
            <stop offset="0%" stop-color="#FFFFFF" stop-opacity=".34"/>
            <stop offset="48%" stop-color="#FFF45A" stop-opacity=".12"/>
            <stop offset="100%" stop-color="#FFF45A" stop-opacity="0"/>
        </radialGradient>

        <clipPath id="{{ $boltClipId }}">
            <path d="M 1173 63 L 944 97 C 930 99 922 108 916 122 L 842 302 C 837 314 840 322 851 326 L 980 312 C 988 311 994 307 1000 296 L 877 586 L 1152 265 L 1200 249 C 1207 249 1209 245 1207 237 L 1205 222 L 1065 221 C 1058 221 1059 215 1064 208 L 1173 63 Z"/>
        </clipPath>

        <filter id="{{ $boltShadowId }}" x="-15%" y="-15%" width="145%" height="145%">
            <feGaussianBlur in="SourceAlpha" stdDeviation="1.6" result="blur"/>
            <feOffset in="blur" dx="3.2" dy="3.4" result="offset"/>
            <feComponentTransfer in="offset" result="shadow">
                <feFuncA type="linear" slope=".72"/>
            </feComponentTransfer>
            <feMerge>
                <feMergeNode in="shadow"/>
                <feMergeNode in="SourceGraphic"/>
            </feMerge>
        </filter>
    </defs>

    <g id="flash-{{ $uid }}" fill="url(#{{ $goldId }})" fill-rule="evenodd">
        <path id="flash-f-{{ $uid }}" d="M 381 125 L 379 123 L 157 123 L 152 136 L 82 395 L 174 396 L 197 310 L 201 301 L 309 301 L 311 299 L 328 233 L 220 232 L 219 228 L 223 219 L 228 197 L 231 193 L 362 193 Z"/>
        <path id="flash-l-{{ $uid }}" d="M 399 123 L 396 125 L 322 395 L 527 396 L 566 323 L 565 321 L 434 320 L 487 124 Z"/>
        <path id="flash-a-{{ $uid }}" d="M 534 396 L 721 123 L 814 123 L 878 396 L 781 396 L 768 349 L 646 349 L 618 396 Z M 693 290 L 750 205 L 769 290 Z"/>
        <path id="flash-h-{{ $uid }}" d="M 1204 123 L 1298 123 L 1273 226 L 1378 226 L 1416 123 L 1480 123 L 1409 396 L 1317 396 L 1340 301 L 1231 301 L 1208 396 L 1135 396 Z"/>
    </g>

    <g id="sale-{{ $uid }}" fill="var(--flash-sale-black, #050505)" fill-rule="evenodd">
        <path id="sale-s-{{ $uid }}" d="M 465.00 448.00 C 463.17 434.33 434.50 435.50 417.00 431.00 C 399.50 426.50 377.50 422.67 360.00 421.00 C 342.50 419.33 323.83 420.50 312.00 421.00 C 300.17 421.50 296.83 422.50 289.00 424.00 C 281.17 425.50 273.33 427.00 265.00 430.00 C 256.67 433.00 248.00 435.83 239.00 442.00 C 230.00 448.17 217.83 459.00 211.00 467.00 C 204.17 475.00 201.00 480.50 198.00 490.00 C 195.00 499.50 192.67 514.33 193.00 524.00 C 193.33 533.67 196.50 541.33 200.00 548.00 C 203.50 554.67 207.33 558.67 214.00 564.00 C 220.67 569.33 223.67 574.00 240.00 580.00 C 256.33 586.00 297.33 595.50 312.00 600.00 C 326.67 604.50 324.50 605.00 328.00 607.00 C 331.50 609.00 332.17 609.67 333.00 612.00 C 333.83 614.33 333.67 618.50 333.00 621.00 C 332.33 623.50 332.83 624.83 329.00 627.00 C 325.17 629.17 319.83 633.00 310.00 634.00 C 300.17 635.00 284.00 635.00 270.00 633.00 C 256.00 631.00 240.67 627.17 226.00 622.00 C 211.33 616.83 195.33 594.17 182.00 602.00 C 168.67 609.83 142.50 654.00 146.00 669.00 C 149.50 684.00 182.50 686.33 203.00 692.00 C 223.50 697.67 250.67 701.17 269.00 703.00 C 287.33 704.83 300.83 703.67 313.00 703.00 C 325.17 702.33 333.00 700.83 342.00 699.00 C 351.00 697.17 358.17 695.67 367.00 692.00 C 375.83 688.33 387.00 682.83 395.00 677.00 C 403.00 671.17 409.50 664.17 415.00 657.00 C 420.50 649.83 425.00 644.00 428.00 634.00 C 431.00 624.00 433.17 606.67 433.00 597.00 C 432.83 587.33 430.50 582.50 427.00 576.00 C 423.50 569.50 416.67 562.50 412.00 558.00 C 407.33 553.50 407.67 553.17 399.00 549.00 C 390.33 544.83 375.83 538.17 360.00 533.00 C 344.17 527.83 315.17 521.50 304.00 518.00 C 292.83 514.50 295.33 514.50 293.00 512.00 C 290.67 509.50 289.50 506.00 290.00 503.00 C 290.50 500.00 293.00 496.33 296.00 494.00 C 299.00 491.67 300.83 490.17 308.00 489.00 C 315.17 487.83 325.83 485.67 339.00 487.00 C 352.17 488.33 372.17 492.67 387.00 497.00 C 401.83 501.33 415.00 521.17 428.00 513.00 C 441.00 504.83 466.83 461.67 465.00 448.00 Z"/>
        <path id="sale-a-{{ $uid }}" d="M 692.0 427.0 L 597.0 427.0 L 416.0 681.0 L 407.0 697.0 L 506.0 698.0 L 535.0 654.0 L 648.0 654.0 L 651.0 657.0 L 658.0 697.0 L 755.0 697.0 L 736.0 605.0 Z M 627.0 511.0 L 640.0 592.0 L 574.0 593.0 L 573.0 589.0 L 623.0 513.0 Z"/>
        <path id="sale-l-{{ $uid }}" d="M 820.0 427.0 L 759.0 697.0 L 998.0 697.0 L 1015.0 624.0 L 867.0 623.0 L 880.0 531.0 L 898.0 440.0 L 899.0 427.0 Z"/>
        <path id="sale-e-{{ $uid }}" d="M 1079.0 427.0 L 1015.0 697.0 L 1265.0 698.0 L 1281.0 635.0 L 1281.0 627.0 L 1129.0 627.0 L 1128.0 620.0 L 1131.0 606.0 L 1136.0 593.0 L 1253.0 593.0 L 1268.0 528.0 L 1153.0 528.0 L 1152.0 521.0 L 1157.0 500.0 L 1161.0 495.0 L 1309.0 496.0 L 1325.0 427.0 Z"/>
    </g>

    <g id="lightning-bolt-{{ $uid }}" filter="url(#{{ $boltShadowId }})">
        <path d="M 1173 63 L 944 97 C 930 99 922 108 916 122 L 842 302 C 837 314 840 322 851 326 L 980 312 C 988 311 994 307 1000 296 L 877 586 L 1152 265 L 1200 249 C 1207 249 1209 245 1207 237 L 1205 222 L 1065 221 C 1058 221 1059 215 1064 208 L 1173 63 Z" transform="translate(2.6 3.2)" fill="#170D00" opacity=".92"/>
        <path
            d="M 1173 63 L 944 97 C 930 99 922 108 916 122 L 842 302 C 837 314 840 322 851 326 L 980 312 C 988 311 994 307 1000 296 L 877 586 L 1152 265 L 1200 249 C 1207 249 1209 245 1207 237 L 1205 222 L 1065 221 C 1058 221 1059 215 1064 208 L 1173 63 Z"
            fill="url(#{{ $boltMainId }})"
            stroke="var(--flash-sale-bolt-outline, #D18A00)"
            stroke-width="2"
            stroke-linejoin="round"
        />

        <path
            d="M 1152 265 L 1200 249 L 877 586 Z"
            fill="url(#{{ $boltLowerId }})"
            opacity=".96"
        />


        <path
            d="M 842 302 C 837 314 840 322 851 326
               L 980 312 C 992 311 1000 303 1010 291
               L 1025 280 C 1007 300 996 315 982 319
               L 851 330 C 839 329 834 317 842 302 Z"
            fill="url(#{{ $boltSideId }})"
            opacity=".72"
        />

        <path
            d="M 1173 63 L 1064 221 M 1207 243 L 877 586"
            fill="none"
            stroke="#241500"
            stroke-width="2.4"
            stroke-linecap="round"
            opacity=".85"
        />

        <g clip-path="url(#{{ $boltClipId }})">
            <ellipse cx="1000" cy="165" rx="210" ry="145" fill="url(#{{ $boltHotspotId }})"/>
            <path
                d="M 934 110 C 990 84 1080 76 1167 65
                   L 1060 211 C 1014 218 970 225 925 245 Z"
                fill="url(#{{ $boltGlossId }})"
                opacity=".68"
            />
            <path
                d="M 861 295 C 906 279 959 270 1008 270
                   L 986 310 L 852 326 Z"
                fill="#FFF7A0"
                opacity=".12"
            />
        </g>
    </g>
</svg>
