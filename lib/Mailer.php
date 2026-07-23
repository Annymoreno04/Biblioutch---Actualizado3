<?php
class Mailer {
    private $host;
    private $port;
    private $encryption;
    private $username;
    private $password;
    private $fromEmail;
    private $fromName;
    private $lastError;

    public function __construct($config) {
        $this->host = $config['smtp_host'];
        $this->port = $config['smtp_port'];
        $this->encryption = $config['smtp_encryption'];
        $this->username = $config['smtp_username'];
        $this->password = $config['smtp_password'];
        $this->fromEmail = $config['from_email'];
        $this->fromName = $config['from_name'];
        $this->lastError = '';
    }

    public function getLastError() {
        return $this->lastError;
    }

    public function send($to, $subject, $body) {
        $this->lastError = '';

        if (empty($this->username) || empty($this->password)) {
            $this->lastError = 'Credenciales SMTP no configuradas en el archivo .env';
            error_log("[Mailer] " . $this->lastError);
            return false;
        }

        try {
            $socket = @fsockopen($this->host, $this->port, $errno, $errstr, 30);

            if (!$socket) {
                $this->lastError = "Error de conexión SMTP a {$this->host}:{$this->port} — $errstr ($errno)";
                error_log("[Mailer] " . $this->lastError);
                return false;
            }

            $this->smtpRead($socket);
            $this->smtpCommand($socket, "EHLO localhost");

            if ($this->encryption === 'tls') {
                $this->smtpCommand($socket, "STARTTLS");
                $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if (!$crypto) {
                    $this->lastError = 'Error al activar TLS en la conexión SMTP';
                    error_log("[Mailer] " . $this->lastError);
                    fclose($socket);
                    return false;
                }
                $this->smtpCommand($socket, "EHLO localhost");
            }

            $this->smtpCommand($socket, "AUTH LOGIN");
            $this->smtpCommand($socket, base64_encode($this->username));
            $this->smtpCommand($socket, base64_encode($this->password));
            $this->smtpCommand($socket, "MAIL FROM: <{$this->fromEmail}>");
            $this->smtpCommand($socket, "RCPT TO: <$to>");
            $this->smtpCommand($socket, "DATA");

            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/plain; charset=utf-8\r\n";
            $headers .= "From: {$this->fromName} <{$this->fromEmail}>\r\n";
            $headers .= "To: <$to>\r\n";
            $headers .= "Subject: $subject\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

            $message = $headers . "\r\n" . $body . "\r\n.\r\n";

            fwrite($socket, $message);
            $this->smtpRead($socket);

            $this->smtpCommand($socket, "QUIT");
            fclose($socket);

            return true;
        } catch (Exception $e) {
            $this->lastError = 'Excepción al enviar correo: ' . $e->getMessage();
            error_log("[Mailer] " . $this->lastError);
            if (isset($socket) && $socket) {
                @fclose($socket);
            }
            return false;
        }
    }

    private function smtpCommand($socket, $command) {
        fwrite($socket, $command . "\r\n");
        return $this->smtpRead($socket);
    }

    private function smtpRead($socket) {
        $response = '';
        while ($line = @fgets($socket, 512)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }
}
