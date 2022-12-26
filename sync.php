<?php

require "config/Conexion.php";


// CREATE TABLE IF NOT EXISTS `api` (
//     `id` int(11) NOT NULL,
//     `sku` varchar(50) COLLATE utf8mb4_unicode_520_ci NOT NULL,
//     `cantidad` int(11) NOT NULL
//   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
// ALTER TABLE `api`
//   ADD PRIMARY KEY (`id`);

// ALTER TABLE `api`
//   MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

$sqlDel=" truncate table api ";
ejecutarConsulta($sqlDel);


echo "➜ Obteniendo datos origen ...    <br>";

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
    echo "➜ Combinando datos...    <br>";
    foreach ($items_origin['body'] as $item){

        $sku=$item['producto_id'];
        $cantidad=(int)$item['cantidad'];;
      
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

    echo "➜ Actualizando datos...    <br>";

    //ACTUALIZO EL STOCK EN LA BASE DE DATOS
    $sqlWp="SELECT * from wp0u_postmeta w inner join api a on w.meta_value=a.sku and w.meta_key='_sku'";
    $respSqlWp=ejecutarConsulta($sqlWp);    

    $cont=0;

    while ($rec = $respSqlWp->fetch_object()) {

        $_stock ="UPDATE wp0u_postmeta set meta_value=$rec->cantidad WHERE post_id=$rec->sku AND meta_key='_stock' ";
        $respSt=ejecutarConsulta($_stock);

        if((int)$rec->cantidad >0){
            $_stock_status ="UPDATE wp0u_postmeta set meta_value='instock' WHERE post_id=$rec->sku AND meta_key='_stock_status' ";
            ejecutarConsulta($_stock_status);
        }else{
            $_stock_status ="UPDATE wp0u_postmeta set meta_value='outofstock' WHERE post_id=$rec->sku AND meta_key='_stock_status' ";
            ejecutarConsulta($_stock_status);
        }
        $cont++;
      
    }

    echo $cont." ➜ Datos Actualizados...    <br>";

    

    die();
?>