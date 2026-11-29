<?php
// Database connection. Credentials come from Azure environment variables.
function db_log_errors(string $context): void {
    // Details go to the server log only, never to the visitor
    error_log($context . ': ' . print_r(sqlsrv_errors(), true));
}

function db_connect() {
    $conn = sqlsrv_connect(getenv('server_Name'), [
        'Database' => getenv('myDatabase'),
        'Uid'      => getenv('myUsername'),
        'PWD'      => getenv('Password'),
        'Encrypt'  => true,
        'TrustServerCertificate' => false,   // verify the server's identity
    ]);
    if (!$conn) db_log_errors('Database connection failed');
    return $conn;
}

// Parameterised query. Returns false (and logs why) if it fails.
function db_query($conn, string $sql, array $params) {
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) db_log_errors('Query failed');
    return $stmt;
}
