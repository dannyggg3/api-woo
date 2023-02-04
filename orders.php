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

echo "➜ Obteniendo datos origen ...    <br><BR>";

$params = array(
    'created_at_min' => date( 'Y-m-d', strtotime( 'today' ) ),
    'created_at_max' => date( 'Y-m-d', strtotime( 'tomorrow' ) )
);

$products = $woocommerce->get('orders',$params);

foreach ($products as $item){

    $ruc="";

    foreach ($item->meta_data as  $client) {

        if($client->key=="ruc_"){
            $ruc=$client->value;
        } 
    }


    $json='{
        "numorden": "'.$item->id.'",
        "fecha": "'.$item->date_created.'",
        "estado": "'.$item->status.'",
        "metodopago": "'.$item->payment_method_title.'",
        "total": '.(float)$item->total.',
        "iva": '.(float)$item->total_tax.',
        "envio": 0.0,
        "nota": "",
        "identificacion": "'.$ruc.'",
        "razonsocial": "'.$item->billing->first_name.' '.$item->billing->last_name.'",
        "ciudad": "'.$item->billing->city.'",
        "direccion": "'.$item->billing->address_1.'",
        "email": "'.$item->billing->email.'",
        "telefono": "'.$item->billing->phone.'",
        "identificacion_envio": "'.$ruc.'",
        "razonsocial_envio": "'.$item->shipping->first_name.' '.$item->shipping->last_name.'",
        "ciudad_envio": "'.$item->shipping->city.'",
        "direccion_envio": "'.$item->shipping->address_1.'",
        "email_envio": "'.$item->billing->email.'",
        "telefono_envio": "'.$item->shipping->phone.'",
        "productos": [';

        $i=count($item->line_items)-1;
        $coma=0;

        foreach ($item->line_items as  $products) {

            $json.=' {
                            "codigo": "'.$products->sku.'",
                                    "descripcion": "'.$products->name.'",
                                    "cantidad": '.$products->quantity.',
                                    "precio": '.(float)$products->total.'
                    }';
            if($coma<$i){
                $json.=",";
            }
            $coma++;
        }

        $json.='    ]
    }';

    //envio DATOS;

    echo "➜ ORDEN ...    <br><BR>";
    print_r($json);
    echo '<BR>';

    try {
        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => 'http://191.100.23.116:82/interimpex/api/update_cabecera_detalle_pedido.php',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_POSTFIELDS =>$json,
          CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
          ),
        ));
        
        $response = curl_exec($curl);
        
        curl_close($curl);
        echo "➜ RESPUESTA API ...    <br>";
        echo $response;
        echo "<br>";
    } catch (\Throwable $th) {
        echo '<br>ERROR<br>';
    }
 
}

//echo json_encode($products);

die();

?>
