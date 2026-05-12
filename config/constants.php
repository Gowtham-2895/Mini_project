<?php
declare(strict_types=1);
const APP_NAME           = 'WholesaleIQ';
const APP_TAGLINE        = 'Order smarter. Profit more.';
const GST_RATE           = 0.18;     // 18% GST (CGST 9 + SGST 9)
const CGST_RATE          = 0.09;
const SGST_RATE          = 0.09;
const PRESENCE_INTERVAL  = 30;       // seconds (JS heartbeat)
const PRESENCE_ONLINE    = 120;      // < 2 min  => green
const PRESENCE_RECENT    = 600;      // < 10 min => gray
const LOCK_TTL_SECONDS   = 300;      // 5 minutes
