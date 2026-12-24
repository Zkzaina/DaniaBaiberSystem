<?php

namespace App\Messaging;

use RuntimeException;

/** «اختبار الاتصال» failed; the message is the reason shown in E-814 (no secrets in it). */
class WhatsAppConnectionFailed extends RuntimeException {}
