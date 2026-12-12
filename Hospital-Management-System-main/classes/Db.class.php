<?php 

/*
  This database class contains various db operations in the system.
  Adapted to use Cloudflare D1 REST API (SQLite over HTTPS) while preserving
  all existing Db:: static method signatures and semantics.
*/

class D1Statement{
	private $rows = [];
	private $cursor = 0;
	private $changes = 0;
	private $lastRowId = 0;

	public function __construct(array $rows = [], $changes = 0, $lastRowId = 0){
		$this->rows = array_values($rows);
		$this->changes = (int)$changes;
		$this->lastRowId = (int)$lastRowId;
	}

	public function rowCount(){
		if (!empty($this->rows)) {
			return count($this->rows);
		}
		return 0;
	}

	public function changes(){
		return $this->changes;
	}

	public function lastInsertId(){
		return $this->lastRowId;
	}

	public function fetch($mode = PDO::FETCH_ASSOC){
		if ($this->cursor >= count($this->rows)) {
			return false;
		}
		$row = $this->rows[$this->cursor++];
		if ($mode === PDO::FETCH_NUM) {
			return array_values($row);
		}
		return $row;
	}

	public function fetchAll($mode = PDO::FETCH_ASSOC){
		if ($mode === PDO::FETCH_NUM) {
			return array_map('array_values', $this->rows);
		}
		return $this->rows;
	}
}

class Db{

	// Constructor for PHP 8.x compatibility
	public function __construct(){}

	public static function returnedSQlError($e){
		$msg = is_object($e) && method_exists($e, 'getMessage') ? $e->getMessage() : (string)$e;
		die("<div style='background:#f8d7da;color:#721c24;padding:20px;border-radius:5px;font-family:sans-serif;'><h3>Database Connection Error</h3><p>" . htmlspecialchars($msg) . "</p><p><a href='db_setup.php'>Click here to open Database Setup & Diagnostic Tool</a></p></div>");
	}

	private static function httpRequest($method, $url, $headers, $body = null){
		if (function_exists('curl_init')) {
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			curl_setopt($ch, CURLOPT_TIMEOUT, 20);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
			if ($body !== null) {
				curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
			}
			$responseBody = curl_exec($ch);
			$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$curlErr = curl_error($ch);
			curl_close($ch);

			if ($responseBody === false) {
				throw new Exception("Cloudflare D1 HTTP request failed: " . $curlErr);
			}
			return [$httpCode, $responseBody];
		}

		$opts = [
			'http' => [
				'method' => $method,
				'header' => implode("\r\n", $headers),
				'timeout' => 20,
				'ignore_errors' => true,
			]
		];
		if ($body !== null) {
			$opts['http']['content'] = $body;
		}
		$ctx = stream_context_create($opts);
		$responseBody = @file_get_contents($url, false, $ctx);
		if ($responseBody === false) {
			throw new Exception("Cloudflare D1 HTTP request failed (fopen/stream error).");
		}
		$httpCode = 200;
		if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
			$httpCode = (int)$m[1];
		}
		return [$httpCode, $responseBody];
	}

	/**
	 * Execute a single parameterized SQL query against Cloudflare D1.
	 */
	public static function d1Query($sql, array $params = []){
		$accountId = Config::getCfAccountId();
		$dbId = Config::getCfDatabaseId();
		$token = Config::getCfApiToken();

		if ($accountId === '' || $dbId === '' || $token === '') {
			throw new Exception("Missing Cloudflare D1 credentials. Set CF_API_TOKEN, CF_ACCOUNT_ID, and CF_D1_DATABASE_ID.");
		}

		$payload = ['sql' => (string)$sql];
		if (!empty($params)) {
			$normalized = [];
			foreach ($params as $p) {
				if (is_bool($p)) {
					$normalized[] = $p ? 1 : 0;
				} else {
					$normalized[] = $p;
				}
			}
			$payload['params'] = $normalized;
		}

		$jsonPayload = json_encode($payload);
		$url = Config::getCfD1BaseUrl() . "/query";
		$headers = [
			"Authorization: Bearer {$token}",
			"Content-Type: application/json",
		];

		list($httpCode, $responseBody) = self::httpRequest('POST', $url, $headers, $jsonPayload);
		$decoded = json_decode($responseBody, true);

		if (!is_array($decoded)) {
			throw new Exception("Invalid JSON response from Cloudflare D1 (HTTP {$httpCode}).");
		}

		if (empty($decoded['success'])) {
			$errMsgs = [];
			if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
				foreach ($decoded['errors'] as $err) {
					$errMsgs[] = isset($err['message']) ? $err['message'] : json_encode($err);
				}
			}
			$msg = !empty($errMsgs) ? implode('; ', $errMsgs) : "Cloudflare D1 query failed (HTTP {$httpCode})";
			throw new Exception($msg);
		}

		$first = isset($decoded['result'][0]) && is_array($decoded['result'][0]) ? $decoded['result'][0] : [];
		if (isset($first['success']) && $first['success'] === false) {
			throw new Exception("Cloudflare D1 SQL execution error.");
		}

		$rows = isset($first['results']) && is_array($first['results']) ? $first['results'] : [];
		$meta = isset($first['meta']) && is_array($first['meta']) ? $first['meta'] : [];

		return new D1Statement(
			$rows,
			isset($meta['changes']) ? $meta['changes'] : 0,
			isset($meta['last_row_id']) ? $meta['last_row_id'] : 0
		);
	}

	/**
	 * Execute multi-statement SQL (without parameters) against Cloudflare D1.
	 */
	public static function d1ExecRaw($sql){
		$accountId = Config::getCfAccountId();
		$dbId = Config::getCfDatabaseId();
		$token = Config::getCfApiToken();

		if ($accountId === '' || $dbId === '' || $token === '') {
			throw new Exception("Missing Cloudflare D1 credentials. Set CF_API_TOKEN, CF_ACCOUNT_ID, and CF_D1_DATABASE_ID.");
		}

		$url = Config::getCfD1BaseUrl() . "/query";
		$headers = [
			"Authorization: Bearer {$token}",
			"Content-Type: application/json",
		];
		$jsonPayload = json_encode(['sql' => (string)$sql]);

		list($httpCode, $responseBody) = self::httpRequest('POST', $url, $headers, $jsonPayload);
		$decoded = json_decode($responseBody, true);
		if (!is_array($decoded)) {
			throw new Exception("Invalid JSON response from Cloudflare D1 (HTTP {$httpCode}).");
		}
		if (empty($decoded['success'])) {
			$errMsgs = [];
			if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
				foreach ($decoded['errors'] as $err) {
					$errMsgs[] = isset($err['message']) ? $err['message'] : json_encode($err);
				}
			}
			throw new Exception(!empty($errMsgs) ? implode('; ', $errMsgs) : "Cloudflare D1 execution failed (HTTP {$httpCode})");
		}
		return $decoded;
	}

	/**
	 * Fetch Cloudflare D1 database metadata.
	 */
	public static function d1Metadata(){
		$accountId = Config::getCfAccountId();
		$dbId = Config::getCfDatabaseId();
		$token = Config::getCfApiToken();

		if ($accountId === '' || $dbId === '' || $token === '') {
			throw new Exception("Missing Cloudflare D1 credentials. Set CF_API_TOKEN, CF_ACCOUNT_ID, and CF_D1_DATABASE_ID.");
		}

		$url = Config::getCfD1BaseUrl();
		$headers = [
			"Authorization: Bearer {$token}",
			"Content-Type: application/json",
		];
		list($httpCode, $responseBody) = self::httpRequest('GET', $url, $headers);
		$decoded = json_decode($responseBody, true);
		if (!is_array($decoded) || empty($decoded['success'])) {
			$errMsgs = [];
			if (is_array($decoded) && !empty($decoded['errors'])) {
				foreach ($decoded['errors'] as $err) {
					$errMsgs[] = isset($err['message']) ? $err['message'] : json_encode($err);
				}
			}
			throw new Exception(!empty($errMsgs) ? implode('; ', $errMsgs) : "Failed to connect to Cloudflare D1 (HTTP {$httpCode})");
		}
		return isset($decoded['result']) ? $decoded['result'] : [];
	}

	public static function connect(){
		try {
			self::d1Query("SELECT 1");
			return true;
		} catch (Exception $e) {
			self::returnedSQlError($e);
		}
		return false;
	}

	private static function normalizeParams($whereValue){
		if (is_array($whereValue)) {
			return array_values($whereValue);
		}
		return [$whereValue];
	}

	public static function insert($table, array $columns, array $colValues){
		try {
			$colsSql = implode(", ", $columns);
			$placeholders = implode(", ", array_fill(0, count($columns), "?"));
			$sql = "INSERT INTO {$table} ({$colsSql}) VALUES ({$placeholders})";
			self::d1Query($sql, array_values($colValues));
			return 1;
		} catch (Exception $e) {
			self::returnedSQlError($e);
		}
	}

	public static function update($table, array $columns, array $colValues, $where, $whereValue){
		try {
			$setParts = [];
			foreach ($columns as $col) {
				$setParts[] = " {$col} = ? ";
			}
			$sql = "UPDATE {$table} SET " . implode(", ", $setParts) . " WHERE {$where}";
			$params = array_merge(array_values($colValues), self::normalizeParams($whereValue));
			self::d1Query($sql, $params);
			return 1;
		} catch (Exception $e) {
			self::returnedSQlError($e);
		}
	}

	public static function delete($table, $where, $whereValue){
		try {
			if ($where != "") {
				$sql = "DELETE FROM {$table} WHERE {$where}";
				self::d1Query($sql, self::normalizeParams($whereValue));
			} else {
				self::d1Query("DELETE FROM {$table}");
			}
		} catch (Exception $e) {
			self::returnedSQlError($e);
		}
	}

	public static function fetchAll($table, $where, $whereValue, $order, $limit){
		$limitSql = ($limit == "") ? "" : " LIMIT {$limit} ";
		$orderSql = ($order == "") ? "" : " ORDER BY {$order} ";
		try {
			if ($where != "") {
				$sql = "SELECT * FROM {$table} WHERE {$where} {$orderSql} {$limitSql}";
				return self::d1Query($sql, self::normalizeParams($whereValue));
			} else {
				$sql = "SELECT * FROM {$table} {$orderSql} {$limitSql}";
				return self::d1Query($sql);
			}
		} catch (Exception $e) {
			return false;
		}
	}

	public static function fetchSpecial($table, $where, $whereValue, $groupBy, $order, $limit){
		$limitSql = ($limit == "") ? "" : " LIMIT {$limit} ";
		$orderSql = ($order == "") ? "" : " ORDER BY {$order} ";
		$groupSql = ($groupBy == "") ? "" : " GROUP BY {$groupBy} ";
		try {
			if ($where != "") {
				$sql = "SELECT * FROM {$table} WHERE {$where} {$groupSql} {$orderSql} {$limitSql}";
				return self::d1Query($sql, self::normalizeParams($whereValue));
			} else {
				$sql = "SELECT * FROM {$table} {$groupSql} {$orderSql} {$limitSql}";
				return self::d1Query($sql);
			}
		} catch (Exception $e) {
			return false;
		}
	}

	public static function fetchCols($table, array $cols, $where, $whereValue, $order, $limit){
		$limitSql = ($limit == "") ? "" : " LIMIT {$limit} ";
		$orderSql = ($order == "") ? "" : " ORDER BY {$order} ";
		$colsSql = implode(", ", $cols);
		try {
			if ($where != "") {
				$sql = "SELECT {$colsSql} FROM {$table} WHERE {$where} {$orderSql} {$limitSql}";
				return self::d1Query($sql, self::normalizeParams($whereValue));
			} else {
				$sql = "SELECT {$colsSql} FROM {$table} {$orderSql} {$limitSql}";
				return self::d1Query($sql);
			}
		} catch (Exception $e) {
			return false;
		}
	}

	public static function fetch($table, $columns, $whereClause, $whereValue, $orderBy, $limit, $groupBy){
		$limitSql = ($limit == "") ? "" : " LIMIT {$limit} ";
		$orderSql = ($orderBy == "") ? "" : " ORDER BY {$orderBy} ";
		$groupSql = ($groupBy == "") ? "" : " GROUP BY {$groupBy} ";

		try {
			if ($columns == "") {
				$colsSql = "*";
			} elseif (is_array($columns)) {
				$colsSql = implode(", ", $columns);
			} else {
				$colsSql = $columns;
			}

			$hasWhere = ($whereClause !== "" && $whereValue !== "" && $whereValue !== null && $whereValue !== []);
			if ($hasWhere) {
				$sql = "SELECT {$colsSql} FROM {$table} WHERE {$whereClause} {$groupSql} {$orderSql} {$limitSql}";
				return self::d1Query($sql, self::normalizeParams($whereValue));
			} else {
				$sql = "SELECT {$colsSql} FROM {$table} {$groupSql} {$orderSql} {$limitSql}";
				return self::d1Query($sql);
			}
		} catch (Exception $e) {
			return false;
		}
	}
	
	public static function table($table, array $cols){
		// placeholder
	}

	public static function count($query){
		if (!$query) {
			return 0;
		}
		if ($query instanceof D1Statement || $query instanceof PDOStatement) {
			return $query->rowCount();
		}
		if (is_object($query) && method_exists($query, 'rowCount')) {
			return $query->rowCount();
		}
		if ($query instanceof mysqli_result) {
			return $query->num_rows;
		}
		return 0;
	}

	public static function assoc($query){
		if (!$query) {
			return null;
		}
		if ($query instanceof D1Statement || $query instanceof PDOStatement) {
			return $query->fetch(PDO::FETCH_ASSOC);
		}
		if (is_object($query) && method_exists($query, 'fetch')) {
			return $query->fetch(PDO::FETCH_ASSOC);
		}
		if ($query instanceof mysqli_result) {
			return $query->fetch_assoc();
		}
		return null;
	}

	public static function num($query){
		if (!$query) {
			return null;
		}
		if ($query instanceof D1Statement || $query instanceof PDOStatement) {
			return $query->fetch(PDO::FETCH_NUM);
		}
		if (is_object($query) && method_exists($query, 'fetch')) {
			return $query->fetch(PDO::FETCH_NUM);
		}
		if ($query instanceof mysqli_result) {
			return $query->fetch_row();
		}
		return null;
	}

	public static function getCount($table, $where, $whereValue, $order, $limit){
		$q = self::fetchAll($table, $where, $whereValue, $order, $limit);
		return self::count($q);
	}

	public static function get($table, $colToken, $tokenValue, $field){
		try {
			if (strpos($colToken, '=') === false && strpos($colToken, '?') === false) {
				$sql = "SELECT {$field} FROM {$table} WHERE {$colToken} = ?";
			} else {
				$sql = "SELECT {$field} FROM {$table} WHERE {$colToken}";
			}
			$stmt = self::d1Query($sql, [$tokenValue]);
			if ($stmt && $stmt->rowCount()) {
				$data = $stmt->fetch(PDO::FETCH_NUM);
				return $data ? $data[0] : "";
			}
		} catch (Exception $e) {
			return "";
		}
		return "";
	}

	public static function form(array $label, $labelDistance, array $name, array $type, $submit){
		$form = "<form method='post' class='form-horizontal' action='' style='margin-top: 20px;'>";
		$startForm = 0; 
		$totalFields = count($name); 
		while($startForm < $totalFields){
			$inputDistance = 12 - (int)$labelDistance; 
			$form .="<div class='form-group'>";
			$form .="<label class='col-md-$labelDistance'>".$label[$startForm]."</label>";
			$form .="<div class='col-md-$inputDistance'><input type='".$type[$startForm]."' name='".$name[$startForm]."' class='form-control'/></div>";
			$form .="</div>";

			$startForm ++; 
		}

		$form .= "<div class='form-group'>
					<div class='col-md-$labelDistance'></div> 
					<div class='col-md-$inputDistance'> 
						<input type='submit' value='$submit' class='btn btn-primary' />
					</div> 
		          </div> "; 
		$form .= "</form>"; 

		echo $form; 
	}
	
	public static function formSpecial($label, $labelDistance, $name, $type, $textAreaLabel, $textAreaName, $selectLabel, $select, $selectOptions, $submit){
		$form = "<form method='post' class='form-horizontal' action='' style='margin-top: 20px;'>";
		$startForm = 0; 
		$totalFields = is_array($name) ? count($name) : 0; 
		$inputDistance = 12 - (int)$labelDistance;
		while($startForm < $totalFields){
			$form .="<div class='form-group'>";
			$form .="<label class='col-md-$labelDistance'>".$label[$startForm]."</label>";
			$form .="<div class='col-md-$inputDistance'><input type='".$type[$startForm]."' name='".$name[$startForm]."' class='form-control'/></div>";
			$form .="</div>";

			$startForm ++; 
		}
		
		if(!empty($textAreaLabel) && is_array($textAreaLabel)){
			$startTextArea = 0; 
			while($startTextArea < count($textAreaLabel)){
				$form .="<div class='form-group'>";
				$form .="<label class='col-md-$labelDistance'>".$textAreaLabel[$startTextArea]."</label>";
				$form .="<div class='col-md-$inputDistance'><textarea name='".$textAreaName[$startTextArea]."' class='form-control'></textarea></div>";
				$form .="</div>";
				
				$startTextArea ++; 
			}
		}
		
		if(!empty($select) && is_array($select)){
			$startSelect = 0; 
			while($startSelect < count($selectLabel)){
				$form .="<div class='form-group'>";
				$form .="<label class='col-md-$labelDistance'>".$selectLabel[$startSelect]."</label>";
				$form .="<div class='col-md-$inputDistance'><select name='".$select[$startSelect]."' class='form-control'><option value=''>--Select--</option>";
				$startOptions = 0; 
				if (is_array($selectOptions)) {
					while($startOptions < count($selectOptions)){
						$form .= "<option value='".$selectOptions[$startOptions]."'>".$selectOptions[$startOptions]."</option>";
						$startOptions ++; 
					}
				}
				$form .="</select></div>";
				$form .="</div>";
				
				$startSelect ++; 
			}
		}

		$form .= "<div class='form-group'><div class='col-md-$labelDistance'></div><div class='col-md-$inputDistance'><input type='submit' value='$submit' class='btn btn-primary' /></div></div> "; 
		$form .= "</form>"; 

		echo $form; 
	}
}
