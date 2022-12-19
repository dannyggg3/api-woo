<?php
require __DIR__ . '/vendor/autoload.php';
use Automattic\WooCommerce\Client;

// Conexión WooCommerce API destino
// ================================
$url_API_woo = 'https://specialized.com.ec/';
$ck_API_woo = 'ck_081c6c3859d3c1eb40ec6a4e56284f904f07b4c3';
$cs_API_woo = 'cs_88d3e0c6387026036bdafcde25b3a92d9223c26a';

$woocommerce = new Client(
    $url_API_woo,
    $ck_API_woo,
    $cs_API_woo,
    ['version' => 'wc/v3']
);
// ================================



//// GET SKUS FROM DATABASE

require "config/Conexion.php";

$sql="SELECT * from wp0u_postmeta where meta_key='_sku' and meta_value='96522-7611' limit 1;";
$resp=ejecutarConsulta($sql);
$item_data = [];
echo "➜ Obteniendo datos origen ...    \n";
 while($reg=$resp->fetch_object()) {

 

   $reg->meta_value=str_replace("{","",$reg->meta_value);

    // Conexión API origen
        // ===================
        $url_API="http://191.100.23.116:82/interimpex/api/sp_inventariocodigo.php?alterno=".$reg->meta_value;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_URL,$url_API);

       
        $items_origin = curl_exec($ch);
        curl_close($ch);

        if ( ! $items_origin ) {
            exit('❗Error en API origen');
        }
        // ===================

        
        $items_origin=str_replace($reg->meta_value,"",$items_origin);
        $items_origin = json_decode($items_origin, true);

        

        if(empty($items_origin['message'])){

                $cantidad=0;
                foreach ($items_origin['body'] as $item){
                    $cantidad+=$item['cantidad']; 
            }

            $_stock ="UPDATE wp0u_postmeta set meta_value='$cantidad' WHERE post_id=$reg->post_id AND meta_key='_stock' ";
            $respSt=ejecutarConsulta($_stock);

            if((int)$cantidad >0){
                $_stock_status ="UPDATE wp0u_postmeta set meta_value='instock' WHERE post_id=$reg->post_id AND meta_key='_stock_status' ";
                ejecutarConsulta($_stock_status);
            }else{
                $_stock_status ="UPDATE wp0u_postmeta set meta_value='outofstock' WHERE post_id=$reg->post_id AND meta_key='_stock_status' ";
                ejecutarConsulta($_stock_status);
            }
           

            $item_data[] = [
                'id' => $reg->meta_value,
                //'regular_price' => $search_item['price'],
                'stock_quantity' => $cantidad
            ];

               
        }    
 }

 print_r($item_data);

 

  // Construimos información a actualizar en lotes
  $data = [
    'update' => $item_data,
];



echo "➜ Actualización en lote ... \n";
echo '<br>';
print_r($data);

// Actualización en lotes
$result = $woocommerce->post('products/batch', $data);

if (! $result) {
    echo("❗Error al actualizar productos \n");
    echo '<br>';
} else {
    print("✔ Productos actualizados correctamente \n");
    echo '<br>';
}

 die();



////
