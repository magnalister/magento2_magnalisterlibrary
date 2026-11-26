<?php
    /* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
    /* @var $oList ML_Temu_Model_List_Temu_Order */
     if (!class_exists('ML', false))
         throw new Exception();

    $aColorMap = array(
        'not' => 'Gray',
        'partly' => 'Orange',
        'full' => 'Green'
    );
?>
<table>
    <tr>
        <td ><div title="<?php echo $aOrder['CompletelyShipped']?>" class="status<?php echo $aColorMap[$aOrder['CompletelyShipped']]?>"></div></td>
    </tr>
</table>
