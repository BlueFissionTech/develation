<?php
namespace BlueFission\Net;

use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Data\FileSystem;
use BlueFission\HTML\HTML;
use BlueFission\DataTypes;
use BlueFission\Obj;
use BlueFission\Val;
use BlueFission\Num;
use BlueFission\Str;
use BlueFission\Arr;

/**
 * Class Email
 * 
 * @package BlueFission\Net
 */
class Email extends Obj implements IConfigurable, IEmail
{	
    use Configurable;

    /**
     * An array that stores the email configurations.
     * 
     * @var array
     */
    protected $_config = [
        'sender' => '',
        'html'=>false,
        'eol' => "\r\n",
    ];

    /**
     * An array that stores the email headers.
     *
     * @var Arr
     */
    private Arr $_headers;

    /**
     * An array that stores the email attachments.
     *
     * @var Arr
     */
    private Arr $_attachments;

    /**
     * An array that stores the email recipients.
     *
     * @var Arr
     */
    private Arr $_recipients;

    /**
     * A constant to represent default recipients.
     * 
     * @var string
     */
    const TO = 'default';

    /**
     * A constant to represent CC recipients.
     * 
     * @var string
     */
    const CC = 'cc';

    /**
     * A constant to represent BCC recipients.
     * 
     * @var string
     */
    const BCC = 'bcc';

    /**
     * An array that stores the email data such as 'from', 'message', 'subject'.
     * 
     * @var array
     */
    protected $_data = [
        'from'=>'',
        'message'=>'',
        'subject'=>'',
        'additional'=>''
    ];

    protected $_types = [
    	'from'=>DataTypes::STRING,
		'message'=>DataTypes::STRING,
		'subject'=>DataTypes::STRING,
		'additional'=>DataTypes::STRING
    ];

    /**
     * Constructor function to initialize email data such as recipients, from, subject, message, cc, bcc, html, headers_r, additional and attachments.
     * 
     * @param string $recipient
     * @param string $from
     * @param string $subject
     * @param string $message
     * @param string $cc
     * @param string $bcc
     * @param bool $html
     * @param string $headers_r
     * @param string $additional
     * @param string $attachments
     */
    public function __construct($recipient = null, $from = null, $subject = null, $message = null, $cc = null, $bcc = null, $html = false, $headers_r = null, $additional = null, $attachments = null)
    {
		$this->initializeConfigurable($config);
		parent::__construct();

		$this->_config = Arr::make($this->_config);
		$this->_headers = Arr::make();
		$this->_attachments = Arr::make();
		$this->_recipients = Arr::make();

		$recipient = Arr::toArray($recipient);
		$cc = Arr::toArray($cc);
		$bcc = Arr::toArray($bcc);

        //Prepare addresses
        $this->recipients($recipient);
        $this->recipients($cc, null, self::CC);
        $this->recipients($bcc, null, self::BCC);
        $this->from( $from );
        $this->subject( $subject );
        $this->body( $message );
        $this->additional( $additional );
        $this->headers( $headers_r );
        $this->attach( $attachments );
    }

    /**
     * A function to set or get the value of an email data field.
     * 
     * @param string $field
     * @param null $value
     * @return mixed
     */
	public function field(string $field, $value = null): mixed
	{
		if ( !$this->_data->hasKey($field) ) {
			return null;
		}

		if ( Val::isNotNull($value) ) 
		{
			$this->_data[$field] = $value;

			return $this;
		}

		return parent::field($field);
	}

	/**
	 * headers - retrieves or sets the headers
	 * 
	 * @param mixed $input  the header name or an array of headers to set
	 * @param mixed $value  the value of the header
	 * 
	 * @return mixed the headers if $input is not provided, the value of the header if $value is not provided, or null if the header does not exist
	 */
	public function headers( $input = null, $value = null )
	{
		if (Str::is($input))
		{
			if (Val::isNull ($value))
				return $this->_headers->hasKey($input) ? $this->_headers[$input] : false;

			$this->_headers[$input] = self::sanitize($value);

			return $this;
		}
		elseif (Arr::is($input))
		{
			foreach ($input as $a=>$b)
				$this->_headers[self::sanitize($a)] = self::sanitize($b);

			return $this;
		}

		if ( Val::isNull($input) )
			return $this->_headers->val();
	}

	/**
	 * attach - retrieves or sets the attachments
	 * 
	 * @param mixed $input  the attachment name or an array of attachments to set
	 * @param mixed $value  the value of the attachment
	 * 
	 * @return mixed the attachments if $input is not provided, the value of the attachment if $value is not provided, or null if the attachment does not exist
	 */
	public function attach( $input = null, $value = null )
	{
		if ( Str::is($input) )
		{
			if ( Val::isNull ($value) )
				return $this->_attachments->hasKey($input) ? $this->_attachments[$input] : null;

			$this->_attachments[$input] = $value;

			return $this;
		}
		elseif ( Arr::is($input) )
		{
			foreach ($input as $a=>$b)
				$this->_attachments[$a] = $b;

			return $this;
		}

		if ( Val::isNull($input) )
			return $this->_attachments->val();
	}

	/**
	 * recipients - retrieves or sets the recipients
	 * 
	 * @param mixed $value  the value of the recipient
	 * @param mixed $name   the name of the recipient
	 * @param mixed $type   the type of the recipient
	 * 
	 * @return mixed the recipients if $value is not provided, or the value of the recipient if it exists, or an empty array if it does not
	 */
	public function recipients($value = null, $name = null, $type = null)
	{
		if (Val::isNull($value)) {
			return $this->_recipients->val();
		}

		if ( !Arr::is($value) ) {
			$value = [$value];
		}
			
		$type = $type ?? self::TO;

		$value = self::filterAddresses($value);

		if ( Val::isNotNull($name) ) {
			$value = [$value[0]=>$name];
		}

		if ( !$value ) {
			return $this;
		}

		$this->_recipients[$type] = $this->_recipients[$type] ?? [];

		$this->_recipients[$type] = ( Val::is($this->_recipients[$type]) && Arr::size( $this->_recipients[$type] ) > 0 ) 
			? Arr::merge( $this->_recipients[$type], $value ) : $value;	

		$this->_recipients[$type] = Arr::iUnique($this->_recipients[$type]);

		return $this;
	}
	
	/**
	 * 
	 * Get recipients based on the type provided or default type.
	 * 
	 * @param string|null $type Type of recipients to get
	 * 
	 * @return array Array of recipients
	 */
	public function getRecipients( $type = null )
	{
	    $type = $type ?? Email::TO;

	    $recipients = $this->_recipients[$type] ?? [];

	    $isAssoc = Arr::isAssoc($recipients);

	    foreach ($recipients as $a=>$b) {
	    	if ( Num::is($a) ) {
	    		$recipients[$b] = $b;
	    	} else {
	    		$recipients[$a] = "{$b} <{$a}>";
	    	}
	    }

	    $recipients = Arr::iUnique($recipients);

	    return $recipients;
	}

	/**
	 * Set the 'From' field of the email.
	 * 
	 * @param string|null $value Email address to set as the 'From' field
	 * @param string|null $name Name to set as the 'From' field
	 * 
	 * @return mixed
	 */
	public function from($value = null, $name = null)
	{
		if (Val::isNull($value)) {
			return $this->field('from') ? $this->field('from') : $this->config('sender');
		}

	    if ( (Val::isNotNull($value)) && !self::validateAddress($value))
	        return $this;

		if (!Arr::is($value) && Val::isNotNull($name))
			$value = [$name=>$value];

	    $this->field('from', $value);

	    return $this;
	}

	/**
	 * Set the message content of the email.
	 * 
	 * @param string|null $value Message content for the email
	 * 
	 * @return mixes The sanitized message content
	 */
	public function body($value = null)
	{   
		if (Val::isNull($value)) {
			return $this->field('message');
		}

	    $value = self::sanitize($value);
	    $this->field('message', $value);

	    return $this;
	}

	/**
	 * Set the subject of the email.
	 * 
	 * @param string|null $value Subject of the email
	 * 
	 * @return mixed
	 */
	public function subject($value = null)
	{
		if ( Val::isNull($value) ) {
			return $this->field('subject');
		}

	    $value = self::sanitize($value);
	    $this->field('subject', $value);

	    return $this;
	}

	/**
	 * Set the 'sendHTML' config.
	 * 
	 * @param bool|null $value Boolean value to set the 'sendHTML' config
	 * 
	 * @return mixed
	 */
	public function sendHTML($value = null)
	{
	    if (Val::isNull($value)) {
	        return $this->config('html');
	    }

	    $this->config('html', $value);

	    return $this;
	}    

	/**
	 * Get the latest status message.
	 * 
	 * @param string|null $message Status message to set
	 * 
	 * @return string The latest status message
	 */
	public function status($message = null)
	{
	    if (Val::isNull($message))
	    {
	        $message = end($this->_status);
	        return $message;
	    }

	    $this->_status[] = $message;

	    return $this;
	}

	/**
	 * Validate an email address.
	 * 
	 * @param string|array $address Email address(es) to validate
	 * 
	 * @return bool Returns true if all email addresses are valid, false otherwise
	 */
	static function validateAddress($address = null)
	{
		$addresses = Arr::make(Arr::toArray($address));
		$p = '/^[a-z0-9!#$%&*+-=?^_`{|}~\.]+([\.\+][a-z0-9!#$%&*+-=?^_`{|}~\.]+)*';
		$p .= '@[a-z0-9][-a-z0-9]*(\.[a-z0-9][-a-z0-9]*)*';
		$p .= '(\.[a-z]{2,}';
		$p .= '|\.xn--[a-z0-9]{2,}';
		$p .= '|\.com|\.net|\.edu|\.org|\.gov|\.mil|\.int|\.biz|\.pro|\.info|\.arpa|\.aero|\.coop|\.name|\.museum|\.au|\.jp|\.tv|\.us|\.nz|\.nt)$/ix';

		$pattern = $p;

		// Regex to get email address from out of  User Name <email@address> format
		$filter = '/(?<=<)?[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}(?=>)?/';

		if ($addresses->isEmpty()) {
			return false;
		}

		foreach ($addresses as $candidate) {
			// get email from User Name <email@address> format
			$matches = Str::make((string)$candidate)->matchPattern($filter) ?? [];
			$email = $matches[0] ?? null;

			$email = $email ?? '';
			if (!Str::matches($email, $pattern)) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Filter out invalid email addresses from an array
	 * 
	 * @param array $addresses The array of email addresses to filter
	 * @return array|bool An array of valid email addresses or false if none are found
	 */
	public function filterAddresses($addresses = null)
	{
		$validAddresses = Arr::make(Arr::toArray($addresses))
			->filter(fn ($address) => self::validateAddress($address))
			->map(fn ($address) => self::sanitize($address))
			->values();

		if ( $validAddresses->isEmpty() ) {
			return false;
		}

		return $validAddresses->val();
	}

	/**
	 * Prepare a readable attachment for MIME output.
	 *
	 * @param mixed $file
	 * @return array|null
	 */
	private function attachmentPayload($file): ?array
	{
		if (!Arr::is($file) || !Arr::hasKey($file, 'file')) {
			return null;
		}

		$path = $file['file'];
		if (!Str::is($path)) {
			return null;
		}

		$contents = FileSystem::fileContents($path);
		if (Val::isNull($contents)) {
			return null;
		}

		return [
			'name' => FileSystem::fileBasename($path),
			'type' => $file['type'] ?? 'application/octet-stream',
			'contents' => chunk_split(base64_encode($contents)),
		];
	}

	/**
	 * Sanitize a given field
	 * 
	 * @param string $field The field to sanitize
	 * @return string The sanitized field
	 */
	static function sanitize( $field )
	{
		if (Val::isNull($field)) return null;
		//Remove line feeds
		$ret = Str::make((string)$field)->replace("\r", "");
		// Remove injected headers
		$find = Arr::make(["/bcc\:/i",
		        "/Content\-Type\:/i",
		        "/Mime\-Type\:/i",
		        "/cc\:/i",
		        "/to\:/i"]);

		foreach ($find as $pattern) {
			$ret->replacePattern($pattern, "");
		}

		return $ret->val();
	}

	/**
	 * Send an email
	 * 
	 * @return IObj
	 */
	public function send() {
		$status = 'Failed to send mail. ';
		$from = $this->from();
		$subject = $this->subject();
		
		$attachments = $this->_attachments;
		
		$eol = $this->config('eol');
		$mime_boundary = md5(time());
		
		//Build Headers
		$this->_headers = Arr::make();
		if ( $attachments->isNotEmpty() )
		{
			$this->_headers['MIME-Version'] = "1.0";
			$this->_headers['Content-Type'] = "multipart/mixed; boundary=\"mixed-{$mime_boundary}\"";
		}
		elseif ($this->sendHTML()) 
		{
			$this->_headers['MIME-Version'] = "1.0";
			$this->_headers['Content-Type'] = "multipart/related; boundary=\"mixed-{$mime_boundary}\"";
		}
		else
		{
			$this->_headers['Content-Type'] = "text/plain; charset=iso-8859-1";
		}
		
		if ($from != '' && self::validateAddress($this->from())) {
			$this->_headers['From'] = "{$from}";
	   		$this->_headers['Reply-To'] = "{$from}";
	   		$this->_headers['Return-Path'] = "{$from}";
	   		$this->_headers['Message-ID'] = "<".time()."-{$from}>";
		}

		$recipients = $this->getRecipients();
		$cc = $this->getRecipients(self::CC) ?? [];
		$bcc = $this->getRecipients(self::BCC) ?? [];
		
		if (Arr::isNotEmpty($cc)) $this->_headers["Cc"] = Arr::make($cc)->join(', ')->val();
		if (Arr::isNotEmpty($bcc)) $this->_headers["Bcc"] = Arr::make($bcc)->join(', ')->val();
		$this->_headers['X-Mailer'] = "PHP/" . phpversion();
		
		//Compile mail data

		foreach ( $this->headers() as $a=>$b )
		{
			$headers = "{$a}: $b";
		}
		$header_info = $this->_headers->join($eol)->val();
		$message = $this->body();
		$message = wordwrap($message, 70);
		
		$body = "";
		
		if ( $attachments->isNotEmpty() )
		{
			foreach( $attachments as $file )
			{
				$payload = $this->attachmentPayload($file);
				if (Val::isNull($payload)) {
					continue;
				}

				$body .= "--mixed-{$mime_boundary}{$eol}";
				$body .= "Content-Type: {$payload['type']}; name=\"{$payload['name']}\"{$eol}";
				$body .= "Content-Transfer-Encoding: base64{$eol}";
				$body .= "Content-Disposition: attachment; filename=\"{$payload['name']}\"{$eol}{$eol}";
				$body .= $payload['contents'].$eol.$eol;
			}
			$body .= "--mixed-".$mime_boundary.$eol;
		}
		
		// Begin message text
		if( $this->sendHTML() === true )
		{
			$body .= "Content-Type: multipart/alternative; boundary: \"alt-{$mime_boundary}\"{$eol}";
			// HTML Text
			$body .= "--alt-".$mime_boundary.$eol;
			$body .= "Content-Type: text/html; charset=iso-8859-1{$eol}";
			$body .= "Content-Transfer-Encoding: 8bit{$eol}{$eol}";
			$body .= $message.$eol.$eol;
			
			// Ready plain text headers
			$body .= "--alt-".$mime_boundary.$eol;
			$body .= "Content-Type: text/plain; charset=iso-8859-1{$eol}";
			$body .= "Content-Transfer-Encoding: 8bit{$eol}{$eol}";
		}	
		
		// Plain Text
		$body .= strip_tags(HTML::br2nl( $message )).$eol.$eol;
		
		// Body end
		if ( $this->sendHTML() )
			$body .= "--alt-{$mime_boundary}--{$eol}{$eol}";
			  
		if ($attachments->isNotEmpty() )
			$body .= "--mixed-{$mime_boundary}--{$eol}{$eol}";  // finish with two eol's for better security. see Injection.
	  
		
		// the INI lines are to force the From Address to be used
		ini_set( "sendmail_from", $this->from() ); 
		
		if (Arr::isEmpty($recipients)) {
			$status .= "The send to address is empty.\n";
		} elseif (!self::validateAddress($this->getRecipients())) {
			$status .= "Email address '" . Arr::make($this->rcpt)->join(', ')->val() . "' is invalid.\n";
		} elseif ($subject == '') {
			$status .= "Subject line is empty.\n";
		} elseif ($message == '') {
			$status .= "Message is empty.\n";
		} elseif (Arr::isNotEmpty($cc) && !self::validateAddress($cc)) {
			$status .= "Invalid address in the CC line\n";
		} elseif (Arr::isNotEmpty($bcc) && !self::validateAddress($bcc)) {
			$status .= "Invalid address in the BCC line\n";
		} elseif (mail ( Arr::make($this->getRecipients())->join(', ')->val(), $this->subject(), $body, $header_info, $this->field('additional') )) {
			$status = "Mail delivered successfully\n";
		}
		ini_restore( "sendmail_from" );
		
		$this->status($status);

		return $this;
	}

	public static function sendMail($to, $from, $subject, $message, $cc = null, $bcc = null, $html = false, $headers_r = null, $additional = null, $attachments = null)
	{
		$mail = new Email($to, $from, $subject, $message, $cc, $bcc, $html, $headers_r, $additional, $attachments);
		$mail->send();
		return $mail->status();
	}

}
