<?php

require "config/Conexion.php";

$sqlDel=" truncate table api ";
ejecutarConsulta($sqlDel);

$sqlQuant ="UPDATE wp0u_postmeta set meta_value=0 WHERE meta_key='_stock' ";
ejecutarConsulta($sqlQuant);
$sqlStatus ="UPDATE wp0u_postmeta set meta_value='outofstock' WHERE meta_key='_stock_status' ";
ejecutarConsulta($sqlStatus);


echo "➜ Obteniendo datos origen ...\n    <br>";

    $curl = curl_init();

    curl_setopt_array($curl, array(
    CURLOPT_URL => 'http://191.100.23.116:82/interimpex/api/sp_inventario.php',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 0,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'GET',
    ));

    $response = curl_exec($curl);

    curl_close($curl);

  

    if ( ! $response ) {
        exit('❗Error en API origen');
    }

    $items_origin = json_decode($response, true);

 

    //RECORRER ARRAY DE CONSULTA 
    echo "➜ Combinando datos...\n    <br>";
    foreach ($items_origin['body'] as $item){

        $bodega=(int)$item['bodega_id'];
        $sku=$item['producto_id'];
        $cantidad=(int)$item['cantidad'];
        
        if ($bodega == 1 || $bodega == 3 || $bodega == 6 || $bodega == 38 || $bodega == 43 || $bodega == 44) {
            $sqlSearch="SELECT `id`, `sku`, `cantidad` FROM `api` WHERE sku='$sku' ";
            $respSqlSearch=ejecutarConsulta($sqlSearch);
            $respSelectSearch=$respSqlSearch->fetch_object();
            if(empty($respSelectSearch)){

                $insertSku="INSERT INTO `api`(`id`, `sku`, `cantidad`) VALUES (null,'$sku','$cantidad')";
                ejecutarConsulta($insertSku);

            }else{
                $updateSku="UPDATE api set cantidad = cantidad+'$cantidad' where sku='$sku'";
                ejecutarConsulta($updateSku);
            }        
        }        
    }

    echo "➜ Actualizando datos...\n    <br>";

    //ACTUALIZO EL STOCK EN LA BASE DE DATOS
    $sqlWp="SELECT * from wp0u_postmeta w inner join api a on w.meta_value=a.sku and w.meta_key='_sku'";
    $respSqlWp=ejecutarConsulta($sqlWp);    

    $cont=0;

    while ($rec = $respSqlWp->fetch_object()) {

        $_stock ="UPDATE wp0u_postmeta set meta_value=$rec->cantidad WHERE post_id=$rec->post_id AND meta_key='_stock' ";
        $respSt=ejecutarConsulta($_stock);

        if((int)$rec->cantidad >0){
            $_stock_status ="UPDATE wp0u_postmeta set meta_value='instock' WHERE post_id=$rec->post_id AND meta_key='_stock_status' ";
            ejecutarConsulta($_stock_status);
        }else{
            $_stock_status ="UPDATE wp0u_postmeta set meta_value='outofstock' WHERE post_id=$rec->post_id AND meta_key='_stock_status' ";
            ejecutarConsulta($_stock_status);
        }
        $cont++;
      
    }

    echo $cont." ➜ Datos Actualizados...\n    <br>";

    

    die();
?>
