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
class SmackUltimateExportHelper {

	public function createCSVHeaders($exportposttype){
		global $wpdb;
		$Header = array();
		$post_type = $exportposttype;

		$header_query1 = $wpdb->get_results($wpdb->prepare("SELECT * FROM  $wpdb->posts where post_type = %s",$post_type));
	  //      $header_query1 = $wpdb->get_results($wpdb->prepare("select * from $wpdb->posts where post_type = %s",$post_type));
		$header_query2 = "SELECT post_id, meta_key, meta_value FROM  $wpdb->posts wp JOIN $wpdb->postmeta wpm  ON wpm.post_id = wp.ID where wp.post_type = '$post_type' and meta_key NOT IN ('_edit_lock','_edit_last') and meta_key NOT LIKE 'field_%' and meta_key NOT LIKE '_wp_types%'";
		
		$result_header_query1 = $header_query1;
		$result_header_query2 = $wpdb->get_results($header_query2);
		foreach ($result_header_query1 as $rhq1_key) {
			foreach ($rhq1_key as $rhq1_headkey => $rhq1_headval) {
				if (!in_array($rhq1_headkey, $Header))
					$Header[] = $rhq1_headkey;
			}
		}
		$unwantedHeader = array();
		foreach($this->get_acf_values() as $acfKey => $acfVal) {
			$unwantedHeader[] = '_' . $acfKey;
			if(!in_array($acfKey, $unwantedHeader)) {
				$Header[] = $acfKey;
				$unwantedHeader[] = $acfKey;
			}
		}
		$customfields = array_merge($this->get_types_fields(),$this->get_aiseo_fields(),$this->get_yoast_seo_fields());
		if(!empty($customfields)){
			foreach($customfields as $fdkey => $fdval){
				if(!in_array($fdkey, $unwantedHeader)) {
					$Header[] = $fdval;
					$unwantedHeader[] = $fdkey;
				}
			}
		}
		foreach ($result_header_query2 as $rhq2_headkey) {
			if (!in_array($rhq2_headkey->meta_key, $Header)) {
				if(!in_array($rhq2_headkey->meta_key, $unwantedHeader)) {
					$Header[] = $rhq2_headkey->meta_key;
				}
			}
		}
		$alltaxonomies = get_taxonomies();
		if(!empty($alltaxonomies)){
			foreach($alltaxonomies as $alltaxkey){
				$Header[] = $alltaxkey;
			}
		}
		if(!in_array('featured_image',$Header))
			$Header[] = 'featured_image';
		return $Header;
	}

	public function get_post_datas($postID) {
		global $wpdb;
		$PostData = array();
		//$query1 = "SELECT wp.* FROM $wpdb->posts wp where ID=$postID";
		
	//	$result_query1 = $wpdb->get_results($query1);
		$result_query1 = $wpdb->get_results($wpdb->prepare("SELECT * FROM  $wpdb->posts where ID = %d",$postID));
		if (!empty($result_query1)) {
			foreach ($result_query1 as $posts) {
				foreach ($posts as $post_key => $post_value) {
					if ($post_key == 'post_status') {
						if (is_sticky($postID)) {
							$PostData[$post_key] = 'Sticky';
							$post_status = 'Sticky';
						} else {
							$PostData[$post_key] = $post_value;
							$post_status = $post_value;
						}
					} else {
						$PostData[$post_key] = $post_value;
					}
					if ($post_key == 'post_password') {
						if ($post_value) {
							$PostData['post_status'] = "{" . $post_value . "}";
						} else {
							$PostData['post_status'] = $post_status;
						}
					}
					if ($post_key == 'comment_status') {
						if ($post_value == 'closed') {
							$PostData['comment_status'] = 0;
						}
						if ($post_value == 'open') {
							$PostData['comment_status'] = 1;
						}
					}
				}
			}
		}
		return $PostData;
	}

	public function getall_ids($exportposttype, $request) {
		global $wpdb;
		$post_type = $exportposttype;
		$get_post_ids = "select DISTINCT ID from $wpdb->posts p join $wpdb->postmeta pm ";

		if($post_type == 'custompost')
			$post_type = $request['export_custompost_type'];

		$get_post_ids .= " where p.post_type = '$post_type'";
		if(isset($request['getdatawithspecificstatus'])) {
			if(isset($request['postwithstatus']) && $request['postwithstatus'] == 'All') {
				$get_post_ids .= " and p.post_status in ('publish','draft','future','private','pending')";
			} else if(isset($request['postwithstatus']) && ($request['postwithstatus'] == 'Publish' || $request['postwithstatus'] == 'Sticky')) {
				$get_post_ids .= " and p.post_status in ('publish')";
			} else if(isset($request['postwithstatus']) && $request['postwithstatus'] == 'Draft') {
				$get_post_ids .= " and p.post_status in ('draft')";
			} else if(isset($request['postwithstatus']) && $request['postwithstatus'] == 'Scheduled') {
				$get_post_ids .= " and p.post_status in ('future')";
			} else if(isset($request['postwithstatus']) && $request['postwithstatus'] == 'Private') {
				$get_post_ids .= " and p.post_status in ('private')";
			} else if(isset($request['postwithstatus']) && $request['postwithstatus'] == 'Pending') {
				$get_post_ids .= " and p.post_status in ('pending')";
			} else if(isset($request['postwithstatus']) && $request['postwithstatus'] == 'Protected') {
				$get_post_ids .= " and p.post_status in ('publish') and post_password != ''";
			}
		} else {
			$get_post_ids .= " and p.post_status in ('publish','draft','future','private','pending')";
		}
		if(isset($request['getdata_for_specificperiod'])) {
			if(isset($request['postdatefrom']) && isset($request['postdateto']) && !empty($request['postdatefrom']) && !empty($request['postdateto'])) {
				$get_post_ids .= " and p.post_date >= '" . $request['postdatefrom'] . "' and p.post_date <= '" . $request['postdateto'] . "'";
			}
			else if(isset($request['postdatefrom']) && !empty($request['postdatefrom'])){
				$get_post_ids .= " and p.post_date >= '" . $request['postdatefrom'] . "'" ;
			}
			else if(isset($request['postdateto']) && !empty($request['postdateto'])){
				$get_post_ids .= " and p.post_date <= '" . $request['postdateto'] ."'" ;
			}
		}
		if(isset($request['getdatabyspecificauthors'])) {
			if(isset($request['postauthor']) && $request['postauthor'] != 0) {
				$get_post_ids .= " and p.post_author = {$request['postauthor']}";
			}
		}
		$result = $wpdb->get_col($get_post_ids);
		if(isset($request['getdatawithspecificstatus'])) {
			if(isset($request['postwithstatus']) && $request['postwithstatus'] == 'Sticky') {
				$sticky_posts = array();
				$get_sticky_posts = get_option('sticky_posts');
				foreach($get_sticky_posts as $sticky_post_id) {
					if(in_array($sticky_post_id, $result))
						$sticky_posts[] = $sticky_post_id;
				}
				return $sticky_posts;
			}
		}
		return $result;
	}

	public function wp_create_nonce_key() {
		return wp_create_nonce('wp_ultimate_exporter');
	}

	public function get_postmeta_datas($postID) {
		global $wpdb;
		$query2 = "SELECT post_id, meta_key, meta_value FROM $wpdb->posts wp JOIN $wpdb->postmeta wpm  ON wpm.post_id = wp.ID where meta_key NOT IN ('_edit_lock','_edit_last') AND ID=$postID";
		$result = $wpdb->get_results($query2);
		return $result;
	}

	public function get_types_fields() {
		$wptypesfields = get_option('wpcf-fields');
		$typesfields = array();
		if(!empty($wptypesfields) && is_array($wptypesfields)) {
			foreach($wptypesfields as $typeFkey){
				$typesfields[$typeFkey['meta_key']] = $typeFkey['name'];
			}
		}
		return $typesfields;
	}

	public function get_acf_values($getspecificfieldtype = null) {
		global $wpdb;
		$checkbox_option_fields = $acf_fields = array();
		// Code for ACF fields
		$get_acf_fields = $wpdb->get_col ( "SELECT meta_value FROM $wpdb->postmeta
                                GROUP BY meta_key
                                HAVING meta_key LIKE 'field_%'
                                ORDER BY meta_key" );
		if(!empty($get_acf_fields) && is_array($get_acf_fields)) {
			foreach ( $get_acf_fields as $acf_value ){
				$get_acf_field = @unserialize($acf_value);
				$acf_fields[$get_acf_field['name']] = "CF: ".$get_acf_field['name'];
				$acf_fields_slug[$get_acf_field['name']] = "_".$get_acf_field['name'];

				if($get_acf_field['type'] == 'checkbox'){
					$checkbox_option_fields[] = $get_acf_field['name'];
				}
			} // Code ends here
		}
		if($getspecificfieldtype == 'checkbox')
			return $checkbox_option_fields;
		else
			return $acf_fields;
	}

	public function get_acfpro_values() {
		global $wpdb;
		$acfchckbx = array();
		$get_acfpro_fields = $wpdb->get_results("SELECT post_content,post_excerpt FROM $wpdb->posts where post_name LIKE 'field_%'");
		if(!empty($get_acfpro_fields) && is_array($get_acfpro_fields)){
			foreach($get_acfpro_fields as $acfpro_key => $acfpro_value){
				$get_acfpro_fd = @unserialize($acfpro_value->post_content);
				if($get_acfpro_fd['type'] == 'checkbox'){
					$acfchckbx[] = $acfpro_value->post_excerpt;
				}
			}
		}
		return $acfchckbx;
	}
	public function get_aiseo_fields() {
		$aioseofields = array('_aioseop_keywords' => 'seo_keywords',
				'_aioseop_description'  => 'seo_description',
				'_aioseop_title'        => 'seo_title',
				'_aioseop_noindex'      => 'seo_noindex',
				'_aioseop_nofollow'     => 'seo_nofollow',
				'_aioseop_disable'      => 'seo_disable',
				'_aioseop_disable_analytics' => 'seo_disable_analytics',
				'_aioseop_noodp'        => 'seo_noodp',
				'_aioseop_noydir'       => 'seo_noydir',);
		return $aioseofields;
	}

	public function get_yoast_seo_fields () {
		$yoastseofields = array('_yoast_wpseo_focuskw'  => 'focus_keyword',
				'_yoast_wpseo_title'    => 'title',
				'_yoast_wpseo_metadesc' => 'meta_desc',
				'_yoast_wpseo_meta-robots-noindex' => 'meta-robots-noindex',
				'_yoast_wpseo_meta-robots-nofollow' => 'meta-robots-nofollow',
				'_yoast_wpseo_meta-robots-adv'  => 'meta-robots-adv',
				'_yoast_wpseo_sitemap-include'  => 'sitemap-include',
				'_yoast_wpseo_sitemap-prio'     => 'sitemap-prio',
				'_yoast_wpseo_canonical'        => 'canonical',
				'_yoast_wpseo_redirect'         => 'redirect',
				'_yoast_wpseo_opengraph-description' => 'opengraph-description',
				'_yoast_wpseo_google-plus-description'  => 'google-plus-description',
		);
		return $yoastseofields;
	}

	public function get_all_terms($postID, $type, $Header_data) {
		// Tags & Categories
		$TermsData = array();
		global $wpdb;
		$postTags = $postCategory = '';
		$taxobj_id = $wpdb->get_col("select term_taxonomy_id from $wpdb->term_relationships where object_id = $postID");
		foreach($taxobj_id as $taxid){
			$taxonomytype = $wpdb->get_col("select taxonomy from $wpdb->term_taxonomy where term_taxonomy_id = $taxid");
			if(!empty($taxonomytype)){
				foreach($taxonomytype as $tagtype){
					if($tagtype == 'category')
						$tagtype = 'post_category';
					if(in_array($tagtype,$Header_data)){
						if($tagtype != 'post_tag' ){
							$taxonomydata = $wpdb->get_col("select name from $wpdb->terms where term_id = $taxid");
							if(!empty($taxonomydata)){
								if(isset($TermsData[$tagtype]))
									$TermsData[$tagtype] = $TermsData[$tagtype] . ',' . $taxonomydata[0];
								else
									$TermsData[$tagtype] = $taxonomydata[0];
							}
						}
						else {
							if(!isset($TermsData['post_tag'])){
								$get_tags = wp_get_post_tags($postID, array('fields' => 'names'));
								foreach ($get_tags as $tags) {
									$postTags .= $tags . ',';
								}
								$postTags = substr($postTags, 0, -1);
								$TermsData[$tagtype] = $postTags;
							}
						}
						if(!isset($TermsData['category'])){
							$get_categotries = wp_get_post_categories($postID, array('fields' => 'names'));
							foreach ($get_categotries as $category) {
								$postCategory .= $category . '|';
							}
							$postCategory = substr($postCategory, 0, -1);
							$TermsData['category'] = $postCategory;
						}

					}

					else{
						$TermsData[$tagtype] = '';
					}
				}
			}
		}

		return $TermsData;
	}

	public function WPExpData($request) {
		global $wpdb;
		$PostMetaData = array();
		$PostData = array();
		$exportposttype = sanitize_text_field($_POST['export_type_name']);
		$export_delimiter = $this->exportDelimiter();
		if($_POST['export_filename'])
			$csv_file_name =sanitize_file_name($_POST['export_filename']).'.csv';
		else
			$csv_file_name='exportas_'.date("Y").'-'.date("m").'-'.date("d").'.csv';
		$wptypesfields = get_option('wpcf-fields');

		if($exportposttype == 'custompost') {
			$exportposttype = $request['export_custompost_type'];
		}
		$Header = $this->createCSVHeaders($exportposttype);
		$result = $this->getall_ids($exportposttype, $request);
		$fieldsCount = count($result);
		if(isset($result)) {
			foreach ($result as $postID) {
				$PostData[$postID] = $this->get_post_datas($postID);
				$result_query2 = $this->get_postmeta_datas($postID);
				$possible_values = array('s:', 'a:', ':{');
				if (!empty($result_query2)) {
					foreach ($result_query2 as $postmeta) {
						$typesFserialized = 0;
						$isFound = explode('wpcf-',$postmeta->meta_key);
						if(count($isFound) == 2){
							foreach($wptypesfields as $typesKey => $typesVal){
								if($postmeta->meta_key == 'wpcf-'.$typesKey){                                                                                                                   $typesis_serialize = @unserialize($postmeta->meta_value);
									if($typesis_serialize !== false)
										$typesFserialized = 1;
									else
										$typesFserialized = 0;
									if($typesFserialized == 1){
										$getMetaData = get_post_meta($postID, $postmeta->meta_key);
										if(!is_array($getMetaData[0])){
											$get_all_values = unserialize($getMetaData[0]);
											$get_values = $get_all_values[0];
										} else {
											$get_values = $getMetaData[0];
										}
										$typesFVal = null;
										if($typesVal['type'] == 'checkboxes'){
											foreach($get_values as $authorKey => $authorVal) {
												foreach($typesVal['data']['options'] as $doKey => $doVal){
													if($doKey == $authorKey)
														$typesFVal .= $doVal['title'].',';
												}
											}
											$typesFVal = substr($typesFVal, 0, -1);
										} elseif($typesVal['type'] == 'skype') {
											$typesFVal = $get_values['skypename'];
										}
										$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = $typesFVal;
									} else {
										$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = $postmeta->meta_value;
									}
								}
							}
						} else {
							// ACF checkbox fields
							$acfserialized = 0;
							if(array_key_exists($postmeta->meta_key, $this->get_acf_values())) {
								$acfis_serialize = @unserialize($postmeta->meta_value);
								if($acfis_serialize !== false)
									$acfserialized = 1;
								else
									$acfserialized = 0;
								if($acfserialized == 0) {
									$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = $postmeta->meta_value;
								} else {
									$acf_checkboxes = $this->get_acf_values('checkbox');
									$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = '';
									if(in_array($postmeta->meta_key, $acf_checkboxes)) {
										$get_all_values = unserialize($postmeta->meta_value);
										foreach($get_all_values as $optKey => $optVal) {
											$PostMetaData[$postmeta->post_id][$postmeta->meta_key] .= $optVal . ',';
										}
										$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = substr($PostMetaData[$postmeta->post_id][$postmeta->meta_key], 0, -1);
									}
								}
							}
							// ACF checkbox fields ends here
							else if ($postmeta->meta_key == '_thumbnail_id') {
								$attachment_file = '';
								$get_attachement = "select guid from $wpdb->posts where ID = $postmeta->meta_value AND post_type = 'attachment'";
								$attachment = $wpdb->get_results($get_attachement);
								if(!empty($attachment)) :
									$attachment_file = $attachment[0]->guid;
								else :
									$attachment_file = '';
								endif;
								$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = '';
								$postmeta->meta_key = 'featured_image';
								$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = $attachment_file;
							}
							else if(is_array($this->get_acf_values()) && in_array($postmeta->meta_key, $this->get_acf_values())){
								$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = '';
								$eshop_products = unserialize($eshop_products); //print_r($eshop_products);
								foreach ($eshop_products as $key) {
									$PostMetaData[$postmeta->post_id][$postmeta->meta_key] .= $key . ',';
								}
								$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = substr($PostMetaData[$postmeta->post_id][$postmeta->meta_key], 0, -1);
							}
							else if(is_array($this->get_acfpro_values()) && in_array($postmeta->meta_key,$this->get_acfpro_values())){
								$chckval = @unserialize($postmeta->meta_value);
								if(!empty($chckval)){
									$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = implode(',',$chckval);
								}

							}
							else {
								$PostMetaData[$postmeta->post_id][$postmeta->meta_key] = $postmeta->meta_value;
							}
						}
					}
				}
				$TermsData[$postID] = $this->get_all_terms($postID,$exportposttype,$Header);
			}

			$ExportData = array();
			// Merge all arrays
			foreach ($PostData as $pd_key => $pd_val) {
				if (array_key_exists($pd_key, $PostMetaData)) {
					$ExportData[$pd_key] = array_merge($PostData[$pd_key], $PostMetaData[$pd_key]);
				} else {
					$ExportData[$pd_key] = $PostData[$pd_key];
				}
				if (array_key_exists($pd_key, $TermsData)) {
					if (empty($ExportData[$pd_key]))
						$ExportData[$pd_key] = array();
					$ExportData[$pd_key] = array_merge($ExportData[$pd_key], $TermsData[$pd_key]);
				}
			}
		}

		$CSVContent = array();
		$otherfields = array();
		foreach ($Header as $header_key) {
			if (is_array($ExportData)) {
				foreach ($ExportData as $ED_key => $ED_val) {
					if(isset($header_key)){
						if (array_key_exists($header_key, $ED_val)) {
							$CSVContent[$ED_key][$header_key] = $ED_val[$header_key];}
						else {
							$CSVContent[$ED_key][$header_key] = null; }
						if (is_array($this->get_aiseo_fields()) && in_array($header_key, $this->get_aiseo_fields()))
							$otherfields = array_merge($otherfields,$this->get_aiseo_fields());
						if (is_array($this->get_yoast_seo_fields()) && in_array($header_key, $this->get_yoast_seo_fields()))
							$otherfields = array_merge($otherfields,$this->get_yoast_seo_fields());
						if (is_array($this->get_types_fields()) && in_array($header_key, $this->get_types_fields() ))
							$otherfields = array_merge($otherfields,$this->get_types_fields());
						else if (is_array($this->get_types_fields()) && array_key_exists('wpcf-'.$header_key,$this->get_types_fields()))
							$otherfields = array_merge($otherfields,$this->get_types_fields());
						if(!empty($otherfields)){
							foreach($otherfields as $otherkey => $otherval){
								if($header_key == $otherval){
									if(!empty($ED_val[$otherkey]))
										$CSVContent[$ED_key][$otherval] = $ED_val[$otherkey];
									else
										$CSVContent[$ED_key][$otherval] = null;
								}
								else if($otherkey == 'wpcf-'.$header_key){
									if(is_array($CSVContent[$ED_key])){
										if(!empty($ED_val[$otherkey]) && !array_key_exists($otherval,$CSVContent[$ED_key])){
											$CSVContent[$ED_key][$otherval] = $ED_val[$otherkey];
											unset($CSVContent[$ED_key][$header_key]);
										}
									}
									else
										$CSVContent[$ED_key][$otherval] = null;

								}
							}
						}
						if(array_key_exists('_wpsc_'.$header_key,$ED_val)) { // WP e-Commerce Custom Fiels
							if( is_serialized( $ED_val['_wpsc_'.$header_key] ) ) {
								$unserialized_wpcf_data = unserialize( $ED_val['_wpsc_'.$header_key] );
								if(!empty($unserialized_wpcf_data))
									$CSVContent[$ED_key][$header_key] = implode('|',$unserialized_wpcf_data);
							} else {
								$CSVContent[$ED_key][$header_key] = $ED_val['_wpsc_'.$header_key];
							}
						}
					}
					else {
						$CSVContent[$ED_key][$header_key] = null;
					}
				}
			}
		}
		$csv = new SmackExportLibrary();
		$csv->encoding(null, 'UTF-8');
		$csv->output ($csv_file_name, $CSVContent, $Header, $export_delimiter);
	}

	public function exportDelimiter(){
		if(isset($_POST['get_data_with_delimiter']) && isset($_POST['post_withdelimiter']) && sanitize_text_field($_POST['post_withdelimiter']) != 'Select'){
			if(sanitize_text_field($_POST['post_withdelimiter']) == "{Space}")
				$export_delimiter = " ";
			elseif(sanitize_text_field($_POST['post_withdelimiter']) == "{Tab}")
				$export_delimiter = "\t";
			else
				$export_delimiter = sanitize_text_field($_POST['post_withdelimiter']);
		}else if(isset($_POST['get_data_with_delimiter']) && !empty($_POST['othersdelimiter'])){
			$export_delimiter = sanitize_text_field($_POST['othersdelimiter']);
		}else{
			$export_delimiter = ',';
		}
		return $export_delimiter;
	}
}
