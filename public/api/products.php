<?php
declare(strict_types=1);
header('Content-Type: application/json');
require_once __DIR__ . '/../../src/db.php';
$pdo= db();
$method = $_SERVER['REQUEST_METHOD'];
function respond(int $status,array $data): void{
    http_response_code($status);
    echo json_encode($data);
    exit;}
function getId(): int
{ $id = filter_var(
        $_GET['id'] ?? null,FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]] );

    if ($id === false) {respond(404, ['error' => 'not found']); } return $id;}
function getProduct(PDO $pdo, int $id): array
{ $stmt = $pdo->prepare(   'SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product=$stmt->fetch();
    if ($product===false) {respond(404,['error' =>'not found']);}

    return $product;}

function validateProduct(): array
{
    $data = json_decode(
        file_get_contents('php://input'), true
    );

    if (!is_array($data)) {
        $data = [];
    }

    $name=$data['name'] ?? null;
    $price =$data['price'] ?? null;
    $stock= array_key_exists('stock', $data) ? $data['stock']:0;
    $errors=[];

    if (!is_string($name)|| preg_match('/\A.{1,100}\z/us',trim($name))!== 1)
        { $errors['name'] = 'Name must be 1 to 100 characters';    }

    if ((!is_int($price)&&!is_float($price))|| !is_finite((float) $price) ||$price<0)
         {$errors['price'] = 'Price must be a non-negative number'; }

    if (!is_int($stock)||$stock<0) 
        { $errors['stock'] = 'Stock must be a non-negative integer';  }

    if (!empty($errors)) 
        {  respond(422, 
        [ 'error'=> 'validation','fields' =>$errors]);}
    return [trim($name), $price, $stock];}
switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            respond(200, getProduct($pdo, getId()));      }
        $stmt = $pdo->prepare
        ( 'SELECT * FROM products ORDER BY id');
        $stmt->execute();
        respond(200,$stmt->fetchAll());
        break; case 'POST':  $values = validateProduct();
     $stmt = $pdo->prepare
        (
            'INSERT INTO products (name, price, stock)
             VALUES (?,?,?)' );
        $stmt->execute($values);
        $id=(int) $pdo->lastInsertId();
        respond(201, getProduct($pdo, $id));
        break;
    case 'PUT':
        $id = getId();
        getProduct($pdo, $id);
        $values= validateProduct();
        $values[] =$id;

        $stmt = $pdo->prepare
        (
            'UPDATE products
             SET name = ?, price = ?, stock = ?
             WHERE id = ?');

        $stmt->execute($values);
        respond(200, getProduct($pdo, $id));
        break;
    case 'DELETE': $id = getId();
        $stmt = $pdo->prepare ('DELETE FROM products WHERE id = ?');

        $stmt->execute([$id]);
if($stmt->rowCount()===0) {
            respond(404, ['error' => 'not found']); }
        respond(200, ['deleted' => true]);
        break;
    default:header('Allow: GET, POST, PUT, DELETE');
        respond(405, ['error' => 'method not allowed']);}
