<?php
/******************************************************************************************
 * WUE_LICENSE is a Tool for exporting CSV from the Wordpress
 * plugin developed by Smackcoders. Copyright (C) 2014 Smackcoders.
 *
 * WUE_LICENSE is free software; you can redistribute it and/or
 * modify it under the terms of the GNU Affero General Public License version 3
 * as published by the Free Software Foundation with the addition of the
 * following permission added to Section 15 as permitted in Section 7(a): FOR
 * ANY PART OF THE COVERED WORK IN WHICH THE COPYRIGHT IS OWNED BY
 * WUE_LICENSE, WUE_LICENSE DISCLAIMS THE WARRANTY OF NON
 * INFRINGEMENT OF THIRD PARTY RIGHTS.
 *
 * WUE_LICENSE is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY
 * or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU Affero General Public
 * License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program; if not, see http://www.gnu.org/licenses or write
 * to the Free Software Foundation, Inc., 51 Franklin Street, Fifth Floor,
 * Boston, MA 02110-1301 USA.
 *
 * You can contact Smackcoders at email address info@smackcoders.com.
 *
 * The interactive user interfaces in original and modified versions
 * of this program must display Appropriate Legal Notices, as required under
 * Section 5 of the GNU Affero General Public License version 3.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License
 * version 3, these Appropriate Legal Notices must retain the display of the
 * WUE_LICENSE copyright notice. If the display of the logo is
 * not reasonably feasible for technical reasons, the Appropriate Legal
 * Notices must display the words
 * "Copyright Smackcoders. 2015. All rights reserved".
 *******************************************************************************************/

if ( ! defined( 'ABSPATH' ) )
        exit;
$export_file = isset($_POST['post_withdelimiter']) ? sanitize_text_field($_POST['post_withdelimiter']) :'' ;
if($export_file){
        include_once(plugin_dir_path(__FILE__).'UltimateExportHelper.php');
        $expObj = new UltimateExportHelper();
        $expObj->WPExpData($_POST);
        die;
}

class WUExporterUI {

	public function export_template(){
		if ( !(isset($_REQUEST['step']))) {?>
			<form method='post' enctype='multipart/form-data' action='<?php echo admin_url() . 'admin.php?page=wp_ultimate_exporter&step=exportposttype'?>' onsubmit="return wue_validate_exportModule();" style = "padding-top:20px;">
				<div class='message' id='show_Msg' style='display:none;'></div><br />
				<div class="layout">
					<h3> Export Data With Advanced Filters </h3>
					<label><h4 style ="padding-left:50px;">Select your module to export the data </h4></label>
					<table>
						<tr>
							<td class ="export_datatype"><label> <input type="radio" name="export_name" value="post" onchange="wue_unset_customPost();" ><span class ="export-type">Post</span> </label></td>
						</tr>
						<tr>
							<td class ="export_datatype"><label> <input type="radio" name="export_name" value="page" onchange="wue_unset_customPost();" ><span class = "export-type">Page</span> </label></td>
						</tr>
						<tr>
							<td class ="export_datatype"><label> <input type="radio" name="export_name" value="custompost" onchange="wue_unset_customPost();" ><span class="export-type">Custom Post</span></label>
								<select name="export_post_type_name" id="export_post_type_name" style="margin-left:10px">
									<option>--Select--</option>
									<?php
									foreach (get_post_types() as $key => $value) {
										if (($value != 'featured_image') && ($value != 'attachment') && ($value != 'wpsc-product') && ($value != 'wpsc-product-file') && ($value != 'revision') && ($value != 'nav_menu_item') && ($value != 'post') && ($value != 'page') && ($value != 'wp-types-group') && ($value != 'wp-types-user-group') && ($value != 'product') && ($value != 'product_variation') && ($value != 'shop_order') && ($value != 'shop_coupon') && ($value != 'acf') && ($value != 'acf-field') && ($value != 'acf-field-group') && ($value != '_pods_pod') && ($value != '_pods_field') && ($value != 'shop_order_refund') && ($value != 'shop_webhook')) {?>
											<option id="<?php echo($value);?>"> <?php echo($value);?> </option>
											<?php
										}
									}?>

								</select>
							</td>
						</tr>
					</table>
					<div style="padding-left:890px;">
						<input type="submit" class="bttn" name="proceed_toexclusion" value="Proceed">
					</div>
			</form>

		<?php }
		if ((isset($_REQUEST['step'])) && sanitize_text_field($_REQUEST['step'])== 'exportposttype' ) {
			$export_post_type = isset($_REQUEST['export_name']) ? sanitize_text_field($_REQUEST['export_name']) : '' ;
			$custom_post = isset($_REQUEST['export_post_type_name']) ? sanitize_text_field($_REQUEST['export_post_type_name']) : '' ;?>
			<form method='post' enctype='multipart/form-data' action= '#' style="padding-top:20px;">
				<input type ="hidden" value = '<?php echo $export_post_type?>' name='export_type_name'>
				<input type ="hidden" value = '<?php echo $custom_post?>' name='export_custompost_type'>
				<div class='message' id='show_Msg' style='display:none;'></div> <br />
				<div class="layout">
					<h3> Export Data With Advanced Filters </h3>
					<label><h4 style ="padding-left:15px;">To export data based on the filters</h4></label>
					<table>
						<tr>
							<td class="expfil"><label><input type='checkbox' name='get_data_with_delimiter' id='get_data_with_delimiter' value='get_data_with_delimiter' onclick='wue_enableExportFilter(this.id);' /><span> <?php echo esc_html__('Export data with auto delimiters');?></span></label>
								<div id='delimiterstatus' style='padding:15px;margin-left:24px;display:none;'>
									<label id='delistatus'><b> Delimiters </b></label>
									<select name='post_withdelimiter' id='post_withdelimiter' style = 'margin-left:5px;margin-top:-7px;' onchange='wue_validate_exportDelimeter();'>
										<option>Select</option>
										<option>,</option>
										<option>:</option>
										<option>;</option>
										<option>{Tab}</option>
										<option>{Space}</option>
									</select>
									<label id ='otherdeli'><b>Other Delimiters</b> </label><input type = 'text' name='othersdelimiter' id ='othersdelimiter' size=6>
								</div>
							</td>
						</tr>
						<tr>
							<td class="expfil"><label><input type='checkbox' name='getdata_for_specificperiod' id='getdata_for_specificperiod' value='getdata_for_specificperiod' onclick='wue_enableExportFilter(this.id);' /><span> Export data for the specific period</span></label>
								<div id='specific_periodexport' style='padding:10px;margin-left:29px;display:none;'>
									<label id='period_startfrom'><b> Start From </b></label>
									<input type='text' class='form-control' name='postdatefrom' style='cursor:default;width:25%;' id='postdatefrom' value='' onchange='wue_validate_dateIntervals();'/>
									<label id='periodendto'><b>End To </b></label>
									<input type='text' class='form-control' name='postdateto' style='cursor:default;width:25%;' id='postdateto' value='' onchange='wue_validate_dateIntervals();'/>

								</div>
							</td>
						</tr>
						<tr>
							<td class="expfil"><label><input type='checkbox' name='getdatawithspecificstatus' id='getdatawithspecificstatus' value='getdatawithspecificstatus' onclick='wue_enableExportFilter(this.id);' /><span>Export data with the specific status</span></label>
								<div id='specificstatusexport' style='padding:15px;margin-left:24px;display:none;'>
									<label id='status'><b>Status </b></label>
									<select name='postwithstatus' id='postwithstatus' style = 'margin-left:5px;margin-top:-7px;'>
										<option>All</option>
										<option>Publish</option>
										<option>Sticky</option>
										<option>Private</option>
										<option>Protected</option>
										<option>Draft</option>
										<option>Pending</option>
									</select>
								</div>
							</td>
						</tr>
						<tr>
							<td class="expfil"><label><input type='checkbox' name='getdatabyspecificauthors' id='getdatabyspecificauthors' value='getdatabyspecificauthors' onclick='wue_enableExportFilter(this.id);' /><span>Export data by specific authors</span></label>
								<div id='specificauthorexport' style='padding:15px;margin-left:24px;display:none;'>
									<label id='authors'><b>Authors</b></label>
									<?php $blogusers = get_users( 'blog_id=1&orderby=nicename' );?>
									<select name='postauthor' id='postauthor' style = 'margin-left:5px;margin-top:-7px;'>
										<option value='0'>All</option>
										<?php foreach( $blogusers as $user ) {?>
											<option value='<?php echo esc_html( $user->ID );?>'> <?php echo esc_html( $user->display_name );?> </option>
										<?php }?>
									</select>
								</div>
							</td>
						</tr>
					</table>
					<script type='text/javascript'>
						jQuery(document).ready(function () {
							jQuery('#postdatefrom').datepicker({
								dateFormat: 'yy-mm-dd'
							});
							jQuery('#postdateto').datepicker({
								dateFormat: 'yy-mm-dd'
							});
						});
					</script>
					<div style="padding-top:10px;">
						<label style ="padding-left:40px;"><b>File Name: </b></label>
						<input type='text' name='export_filename' id='export_filename' value='' placeholder="export_as_<?php echo(date("Y-m-d"));?>" size="18" style="margin-left:27px;">
						<div style="padding-top:10px;">
							<input type="button" class ="bttn" name="backtomodulechooser" id="backtomodulechooser" value="<< Back" onclick="window.location.href = '<?php echo admin_url() . 'admin.php?page=wp_ultimate_exporter'?>'" style="float:left;">
							<input type="submit" class = "bttn" name="proceed_to_exclusion" value="Export" style="float:right;">
						</div>
					</div>
			</form>
		<?php }
	}
}
?>
