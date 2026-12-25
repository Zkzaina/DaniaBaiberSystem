<?php

namespace App\Messaging;

use RuntimeException;

/** The provider refused a message (US-037-b, «إعادة الإرسال»): the page shows E-122 and logs nothing new. */
class WhatsAppSendFailed extends RuntimeException {}
