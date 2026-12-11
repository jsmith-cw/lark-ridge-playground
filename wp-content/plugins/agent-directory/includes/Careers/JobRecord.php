<?php
/**
 * One open job, normalized from whatever shape the feed returns.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Careers;

defined( 'ABSPATH' ) || exit;

final class JobRecord {

	/**
	 * @param string $id              Requisition ID in the HR system, such as REQ-3101.
	 * @param string $title           Job title.
	 * @param string $department      Department name, such as "Claims".
	 * @param string $town            Town the job is based in.
	 * @param string $workplace       on_site, hybrid or remote.
	 * @param string $employment_type full_time, part_time, seasonal or temporary.
	 * @param int    $pay_min         Lowest pay in the range, in whole dollars.
	 * @param int    $pay_max         Highest pay in the range, in whole dollars.
	 * @param string $pay_interval    hour or year.
	 * @param string $posted          Date posted, Y-m-d.
	 * @param string $summary         A short description.
	 * @param string $apply_url       The job's page on the HR system, where people apply.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $title,
		public readonly string $department,
		public readonly string $town,
		public readonly string $workplace,
		public readonly string $employment_type,
		public readonly int $pay_min,
		public readonly int $pay_max,
		public readonly string $pay_interval,
		public readonly string $posted,
		public readonly string $summary,
		public readonly string $apply_url,
	) {}

	/**
	 * The department as it appears in a link: "Customer service" is customer-service.
	 */
	public function department_slug(): string {
		return sanitize_title( $this->department );
	}
}
