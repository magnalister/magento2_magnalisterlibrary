<?php
/**
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * (c) 2010 - 2020 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass("model_db_abstract");

class ML_Database_Model_Db_Mysqli extends ML_Database_Model_Db_Abstract {

    /**
     * @var false|mysqli
     */
    protected $oInstance = null;

    protected $access = array(
        'type' => '', // [pipe|socket|tcpip]
        'host' => '',
        'user' => '',
        'pass' => '',
        'port' => '', // will only be explicitly set for tcpip connections
        'sock' => '', // will only be explicitly set for non tcpip connections, includes windows pipes
        'persistent' => false,
    );

    public function __construct($access) {
        $this->access = array_merge($this->access, $access);
        $this->detectConnectionType();
    }

    protected function detectConnectionType() {
        if (strpos($this->access['host'], '\\') !== false) {
            $this->access['type'] = 'pipe'; // Windows named pipe based connection. e.g. \\.\pipe\MySQL
            $this->access['sock'] = $this->access['host'];
            $this->access['host'] = '.';
        } else if (strpos($this->access['host'], '.sock') !== false) {
            $this->access['type'] = 'socket'; // Unix domain sockets use the file system as their address name space.
            $msock = array();
            if (preg_match('/^([^\:]+)\:(.*)$/', $this->access['host'], $msock)) {
                $this->access['host'] = $msock[1];
                $this->access['sock'] = $msock[2];
            } else {
                $this->access['sock'] = $this->access['host'];
                $this->access['host'] = '';
            }
            // check if the socket really exists
            if (!file_exists($this->access['sock'])) {
                // if not, fallback to tcp/ip and remove the socket information, sometimes we still have a hostname
                $socket = $this->access['sock'];
                $this->access['type'] = 'tcpip';
                $this->access['sock'] = null;

                // if we also don't have a hostname, throw an exception
                if (!$this->access['host']) {
                    throw new Exception('No valid MySQL configuration found, the socket does not exist: '.$socket);
                }
            }
        } elseif (!isset($this->access['port'])) {
            $this->access['type'] = 'tcpip';
            $mport = array();
            if (preg_match('/^[^\:]+\:([0-9]+)$/', $this->access['host'], $mport)) {
                $this->access['port'] = (int)$mport[1];
                $this->access['host'] = str_replace(':'.$this->access['port'], '', $this->access['host']);
            } else {
                $this->access['port'] = (int)ini_get('mysqli.default_port');
            }
            if (empty($this->access['port'])) {
                $this->access['port'] = 3306;
            }
        }
        // for non tcpip connections
        if (empty($this->access['port'])) {
            $this->access['port'] = (int)ini_get('mysqli.default_port');
        }
        $this->access['host'] = str_replace(':'.$this->access['port'], '', $this->access['host']);//if the port is added to host it will remove it
    }

    /**
     * How long (in seconds) the result of one connection probe stays valid.
     * Matches the interval ML_ShopwareCloud_Model_Db_Mysqli used before it was folded in here.
     */
    const CONNECTION_PROBE_INTERVAL = 1.0;

    /** @var float microtime of the last real probe, 0.0 = never probed for this handle */
    protected $fLastConnectionProbe = 0.0;

    /** @var bool result of the last real probe */
    protected $blLastConnectionProbe = false;

    /**
     * Tell whether $this->oInstance is still a usable connection.
     *
     * isConnected() is called on practically every database operation, so the probe is
     * throttled: a real probe runs at most once per CONNECTION_PROBE_INTERVAL and the
     * result is reused in between. Without that throttle a query-heavy page performs one
     * network round trip per call, which on a large product list is hundreds of thousands
     * of them (OTRS 615886: 486,198 on a single page).
     *
     * @return bool
     */
    public function isConnected() {
        if (!is_object($this->oInstance)) {
            return false;
        }
        try {
            $fNow = microtime(true);
            if (
                   $this->fLastConnectionProbe > 0.0
                && ($fNow - $this->fLastConnectionProbe) < self::CONNECTION_PROBE_INTERVAL
            ) {
                return $this->blLastConnectionProbe;
            }
            $this->fLastConnectionProbe = $fNow;
            $this->blLastConnectionProbe = $this->probeConnection();
            return $this->blLastConnectionProbe;
        } catch (Exception $e) {
            MLMessage::gi()->addError($e);
            return false;
        }
    }

    /**
     * One real liveness probe. Must talk to the server: the connection can be closed from
     * the server side (wait_timeout, a KILL, a restart) and no client-side property
     * reflects that until I/O is attempted.
     *
     * PHP 8.4 deprecates mysqli::ping(), because 8.2 removed the reconnect feature that
     * gave it a purpose. Calling it there raises an E_DEPRECATED per call; Symfony's error
     * handler builds a backtrace for every deprecation and Shopware's prod Monolog buffers
     * everything below error level in a fingers_crossed handler declared without
     * buffer_size, i.e. unbounded, which never flushes because no error-level record
     * arrives. On OTRS 615886 that consumed 4 GB in about 13 seconds, with nothing written
     * to var/log/prod-*.log. Note the old @ suppressed only the DISPLAY of the
     * deprecation, not the deprecation itself, so the handler still paid for each one.
     *
     * mysqli::stat() is used instead. It performs a round trip (COM_STATISTICS) without
     * executing a statement, so unlike a query such as "DO 1" it leaves insert_id intact,
     * and it reports a dropped connection by returning false rather than throwing.
     * Measured against a connection killed by the server on PHP 8.2 and 8.4:
     *
     *   probe     open    server-killed   keeps insert_id
     *   ping()    true    throws          yes
     *   DO 1      true    throws          NO (0)
     *   stat()    true    false           yes
     *
     * @return bool
     */
    protected function probeConnection() {
        try {
            if (PHP_VERSION_ID < 80400) {
                // there seems to be no other way than to surpress the error message
                // in order to detect that the connection has been closed,
                // which is a shame.
                return (bool)@$this->oInstance->ping();
            }
            return @$this->oInstance->stat() !== false;
        } catch (Exception $e) {
            return false;
        } catch (Error $e) {
            // PHP 8 throws on a handle that is already closed, and @ does not suppress a
            // throw. The Error class does not exist on PHP 5.6, but this clause can only
            // ever match on PHP 7+, so it stays safe on the supported floor.
            return false;
        }
    }

    /**
     * Discard the throttled probe result, so the next isConnected() really asks the server.
     * Called whenever the handle is replaced.
     *
     * @return void
     */
    protected function resetConnectionProbe() {
        $this->fLastConnectionProbe = 0.0;
        $this->blLastConnectionProbe = false;
    }

    protected $counterman = 0;

    public function connect() {
        ob_start();

        // a new handle must not inherit the previous handle's probe result: connect()
        // itself calls isConnected() below to decide whether the connection succeeded.
        $this->resetConnectionProbe();
        $this->oInstance = mysqli_init();
        $client_flags = 0;

        if (!empty($this->access['encrypt']) && $this->access['encrypt']['ssl']) {
            if ($this->access['encrypt']['ssl_verify']) {
                $client_flags |= MYSQLI_CLIENT_SSL;

                $this->oInstance->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
            }

            if (!empty($this->access['encrypt']['key'])) {
                $client_flags |= MYSQLI_CLIENT_SSL;

                $this->oInstance->ssl_set(
                    isset($this->access['encrypt']['key']) ? $this->access['encrypt']['key'] : null,
                    isset($this->access['encrypt']['cert']) ? $this->access['encrypt']['cert'] : null,
                    isset($this->access['encrypt']['ca']) ? $this->access['encrypt']['ca'] : null,
                    isset($this->access['encrypt']['capath']) ? $this->access['encrypt']['capath'] : null,
                    isset($this->access['encrypt']['cipher']) ? $this->access['encrypt']['cipher'] : null
                );
            }
        }


        switch ($this->access['type']) {
            case 'socket':
            case 'pipe': {
                $this->oInstance->real_connect(
                    ($this->access['persistent'] ? 'p:' : '').$this->access['host'],
                    $this->access['user'], $this->access['pass'], '', (int)$this->access['port'],
                    $this->access['sock'], $client_flags
                );
                break;
            }
            case 'tcpip':
            default: {
                $this->oInstance->real_connect(
                    ($this->access['persistent'] ? 'p:' : '').$this->access['host'],
                    $this->access['user'], $this->access['pass'], '', (int)$this->access['port'],
                    null, $client_flags
                );
                break;
            }
        }
        $warn = ob_get_clean();
        if (!$this->isConnected()) {
            if (
                   ($this->access['type'] == 'tcpip') && ($this->access['host'] == 'localhost')
                || ($this->access['type'] == '') && ($this->access['host'] == 'localhost')
            ) {
                // Fix for broken estugo php config.
                //
                // From: http://stackoverflow.com/questions/13870362/php-mysql-test-database-server
                //
                // This seems to be a common issue, as googling for it yields quite a few results.
                // I experienced this on my two linux boxes as well (never under Windows though) and
                // at some point I resolved to just use 127.0.0.1 on all dev servers. Basically,
                // localhost makes the connection to the MySQL server use a socket, but your
                // configuration doesn't point to the socket file correctly.
                $this->access['type'] = 'tcpip';
                $this->access['host'] = '127.0.0.1';
                return $this->connect();
            }

            if ( //in some case , we should put port at the end of host
                   (strpos($this->access['host'], ':'.$this->access['port']) === false)
                && $this->access['port'] != ''
                && ($this->access['sock'] == '' || strpos($this->access['host'], ':'.$this->access['sock']) !== false)
            ) {
                $this->access['host'] .= ':'.$this->access['port'];
                return $this->connect();
            }

            throw new Exception("Can not connect to database");
        }

        if (!empty($this->charset)) {
            $this->setCharset($this->charset);
        }
    }

    public function close() {

        if ($this->isConnected()) {
            $blClosed = $this->oInstance->close();
            // Drop the throttled probe result and the handle itself. isConnected() has
            // just cached a "true" for this handle, and without clearing it the next calls
            // within CONNECTION_PROBE_INTERVAL would report the closed connection as alive
            // and let query()/escape()/getServerInfo() dereference it, which throws.
            $this->resetConnectionProbe();
            $this->oInstance = null;
            return $blClosed;
        }
        return false;
    }

    public function getLastErrorMessage() {
        if (is_object($this->oInstance) && isset($this->oInstance->error)) {
            return $this->oInstance->error;
        }
        return '';
    }

    public function getLastErrorNumber() {
        if (is_object($this->oInstance) && isset($this->oInstance->errno)) {
            return $this->oInstance->errno;
        }
        return 0;
    }

    public function getServerInfo() {
        if ($this->isConnected()) {
            return $this->oInstance->server_info;
        }
        return false;
    }

    public function setCharset($charset) {
        $this->charset = $charset;
        if ($this->isConnected()) {
            $this->oInstance->set_charset($this->charset);
        }
    }

    public function query($query) {
        if ($this->isConnected()) {
            return $this->oInstance->query($query);
        }
        return false;
    }

    public function escape($str) {
        if ($this->isConnected()) {
            return $this->oInstance->real_escape_string($str);
        }
        return self::fallbackEscape($str);
    }

    public function affectedRows() {
        if (is_object($this->oInstance) && isset($this->oInstance->affected_rows)) {
            return $this->oInstance->affected_rows;
        }
        // re-establishing a connection doesn't make sense here as the new connection
        // can't return the affected row count of the old connection.
        return false;
    }

    public function getInsertId() {
        if ($this->isConnected()) {
            return $this->oInstance->insert_id;
        }
        // same reason as in $this->affectedRows();
        return false;
    }

    public function isResult($m) {
        return $m instanceof mysqli_result;
    }

    public function numRows($result) {
        return $result->num_rows;
    }

    public function fetchArray($result) {
        return $result->fetch_array(MYSQLI_ASSOC);
    }

    public function freeResult($result) {
        return $result->free_result();
    }
}
