Đầu tiên là dashboard

- Là trang tổng quan của hệ thống OCEAN
  -Kiểm tra đúng quyền admin mới được vào
  -Lấy thống kê nhanh:Số sản phẩm,đơn hàng,người dùng ,doanh thu

Luồng chạy
-Đầu tiên là load session+DB
require_once ../includes/session.php;
require_once ../includes/db_connect.php;

-Chặn truy cập trái phép : nếu chưa đăng nhập hoặc role!=1 thì chuyển về login
if(empty($_SESSION['user_id']) || (int)$\_SESSION['user_role'] !== 1) redirect...
Đây là chỗ phân quyền ở login quan trọng nhất

Thống kê

- Dùng try catch để tránh lỗi làm sập trang
  -COUNT sản phẩm đang hoạt động(san_pham.trang_thai=1)
  -COUNT tổng đơn hàng(don_hang)
  -COUNT tổng người dùng(nguoi_dung)
  SUM(tong_tien)doanh thu ước tính,Chỉ tính các trạng thái hợp lệ
  cho_xu_ly,dang_giao,hoan_thanh
  Chuẩn hóa doanh thu 7 ngày
  Query theo DATE(ngay_tao) và GROUP BY ngày
  Sau đó code tạo đủ 7 ngày liên tục(kể cả ngày không có đơn thì doanh thu bằng 0)
  Lấyy thống kê theo trạng thái:Đưa ra số lượng đơn mỗi trạng thái
  Sản phẩm theo doanh thu
  Lấy thông tin của 3 bảng
  chi_tiet_don_hang ct (lấy thanh_tien)
  san_pham sp (lấy ten_san_pham)
  don_hang dh (lọc trạng thái đơn hợp lệ)
  Render HTML+ biểu đồ
  PHP chuyển dữ liệu sang JS bằng
  json_encode($revLabels)
json_encode($revData)...
  Rồi Chart vẽ 3 chart line/donu/bar
  san_pham để đếm sản phẩm, nguoi_dung để đếm người dùng, don_hang để thống kê đơn hàng và doanh thu theo ngày và trạng thái, và chi_tiet_don_hang kết hợp với san_pham để tính top sản phẩm theo doanh thu. Trong đó bảng don_hang là bảng trung tâm.”
  select sum(tong_tien)
  from don_hang
  where trang_thai in('hoan_thanh');
  select count(\*)
  from san_pham
  where trang_thai=1
  SELECT
  ct.san_pham_id,
  ct.ten_san_pham,
  SUM(ct.thanh_tien) AS tong_doanh_thu
  FROM chi_tiet_don_hang ct
  JOIN don_hang dh
  ON dh.id = ct.don_hang_id
  WHERE dh.trang_thai = 'hoan_thanh'
  GROUP BY ct.san_pham_id, ct.ten_san_pham
  ORDER BY tong_doanh_thu DESC
  LIMIT 5;

select ct.ten_san_pham,
COALESCE (sum(ct.thanh_tien),0)as tong_doanh_thu
FROM chi_tiet_don_hang ct
join don_hang dh on dh.id =ct.don_hang_id
where dh.trang_thai='hoan_thanh'
group by ct.ten_san_pham
ORDER by tong_doanh_thu DESC
limit 5;
SELECT date(ngay_tao) as ngay,
COALESCE(sum(tong_tien),0) as tong_doanh_thu
from don_hang
where ngay_tao>= date_sub(CURDATE(),INTERVAL 6 day)
and trang_thai='hoan_thanh'
GROUP by date(ngay_tao)
ORDER by ngay ASC
