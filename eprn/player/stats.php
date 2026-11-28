<?php
/* © Kernel Video Sharing
   https://kernel-video-sharing.com
*/

require_once '../admin/include/setup.php';
require_once '../admin/include/functions_base.php';

$event_str = trim($_REQUEST['event'] ?? '');
$video_id = intval($_REQUEST['video_id'] ?? 0);
if ($event_str)
{
	$stats_settings = @unserialize(file_get_contents("$config[project_path]/admin/data/system/stats_params.dat"));

	$device_type = 0;
	if (intval($stats_settings['collect_player_stats_devices']) == 1)
	{
		$device_type = get_device_type();
	}
	$kt_referer = str_replace('|', '', $_COOKIE['kt_referer'] ?? '');
	$kt_qparams = str_replace('|', '', $_COOKIE['kt_qparams'] ?? '');
	if ($event_str == 'FirstPlay')
	{
		if ($video_id > 0)
		{
			$is_seo_bot = intval(KvsUtilities::is_seo_bot());
			file_put_contents("$config[project_path]/admin/data/stats/video_plays.dat", date('Y-m-d H:i:s') . "|$video_id|$_SERVER[GEOIP_COUNTRY_CODE]|$kt_referer|$kt_qparams|$device_type|$is_seo_bot\n", FILE_APPEND | LOCK_EX);
		}
	} elseif (!KvsUtilities::is_seo_bot())
	{
		$is_embed = 0;
		$embed_profile_id = '';
		if (trim($_REQUEST['embed']) == 'true' || trim($_REQUEST['embed']) == '1')
		{
			$is_embed = 1;
			$embed_profile_id = trim($_REQUEST['embed_profile_id']);
		}
		$event_str = implode('|', explode(',', str_replace('|', ' ', $event_str), 2));

		file_put_contents("$config[project_path]/admin/data/stats/player.dat", date("Y-m-d") . "|$is_embed|$event_str|$_SERVER[GEOIP_COUNTRY_CODE]|$kt_referer|$kt_qparams|$device_type|$embed_profile_id|$video_id\n", FILE_APPEND | LOCK_EX);
	}

	if (strtolower($event_str) == 'videoerror|' && $video_id > 0)
	{
		start_session();
		if (isset($_SESSION['servers_debug'][$video_id]))
		{
			$video_server_info = explode('|', $_SESSION['servers_debug'][$video_id], 2);
			$video_server_group_id = intval($video_server_info[0]);
			$video_server_id = intval($video_server_info[1]);
			if ($video_server_group_id > 0 && $video_server_id > 0)
			{
				$path = "$config[project_path]/admin/data/analysis/storage/group_{$video_server_group_id}.dat";
				if (is_file($path))
				{
					$fp = fopen($path, 'a+');
					if ($fp)
					{
						flock($fp, LOCK_EX);
						$debug_log = @unserialize(file_get_contents($path));
						if (is_array($debug_log))
						{
							if (!isset($debug_log['errors'][$video_server_id]))
							{
								$debug_log['errors'][$video_server_id] = 0;
							}
							$debug_log['errors'][$video_server_id]++;
							ftruncate($fp, 0);
							fwrite($fp, serialize($debug_log));
						}

						flock($fp, LOCK_UN);
						fclose($fp);
					}
				}
			}
		}
	}
}

header('Content-type: image/gif');
header('X-Robots-Tag: noindex, nofollow');
die(base64_decode(get_license_b64_pixel()));