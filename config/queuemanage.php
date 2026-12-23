<?php
require_once 'auto_assign.php';
?>

<!-- TAB 2: ส่วนจัดการคิวจอง (Default Open) -->
<section id="section-queue" class="space-y-6">
    <div class="flex justify-between items-center">
        <h3 class="text-2xl font-bold text-[#382214]">รายการจองคิวทั้งหมด</h3>
        <a
            href="admin-booking.php"
            class="bg-[#047857] hover:bg-[#065f46] text-white px-4 py-2.5 rounded-xl font-medium shadow transition-all flex items-center gap-2"
        >
            <span>+ จองคิวใหม่</span>
        </a>
    </div>
    <form id="dateFilterForm" method="GET" action="dashboard.php" class="flex flex-wrap items-center gap-3 w-full lg:w-auto">
        <input type="hidden" name="tab" value="queue">
        <span class="text-sm font-bold text-[#382214] flex items-center gap-1.5">
            เลือกวันที่ดูคิว:
        </span>
        <input
            type="text"
            id="queue_date_picker"
            name="filter_date"
            value="<?= htmlspecialchars($selected_date) ?>"
            class="bg-white border border-gray-300 rounded-xl px-3 py-2 text-sm font-semibold text-[#382214] bg-white focus:outline-none focus:ring-2 focus:ring-amber-500 cursor-pointer text-center w-44"
        >
        <input
            type="text"
            name="search_query"
            value="<?= htmlspecialchars($_GET['search_query'] ?? '') ?>"
            class="border border-gray-300 rounded-xl pl-9 pr-3 py-2 text-sm text-gray-700 bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500"
        >
        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white text-sm px-2.5 py-1 rounded-lg transition-colors">
            ค้นหา
        </button>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-[#E8E2D5] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-lg text-gray-600">
                <thead class="bg-[#FDFBF7] text-[#382214] font-semibold border-b border-[#E8E2D5]">
                    <tr>
                        <th class="p-4">รหัสจอง</th>
                        <th class="p-4">วัน-เวลา</th>
                        <th class="p-4">ลูกค้า</th>
                        <th class="p-4">บริการที่เลือก</th>
                        <th class="p-4">หมอนวด</th>
                        <th class="p-4">ราคารวม</th>
                        <th class="p-4">สถานะ</th>
                        <th class="p-4 text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($bookings as $b):
                        $b_id = $b['booking_id'] ?? $b['id'];
                        $items = $booking_items_map[$b_id] ?? [];

                        $total_price = 0.0;

                        // คำนวณราคารวม
                        if (!empty($items)) {
                            $total_price = (float) array_sum(array_column($items, 'price'));
                        } elseif (!empty($b['default_price'])) {
                            $total_price = (float) $b['default_price'];
                        } elseif (!empty($b['price'])) {
                            $total_price = (float) $b['price'];
                        }
                        
                        // คำนวณเวลารวม
                        $total_duration = !empty($items)
                            ? array_sum(array_column($items, 'duration'))
                            : ($b['default_duration'] ?? 60);

                        // ดึงรายชื่อหมอที่ว่างไปใช้ตอนแก้ไขคิว
                        $available_staffs_for_this_booking = getAvailableStaffs(
                            $pdo,
                            $b['booking_date'],
                            $b['booking_time'],
                            $total_duration,
                            $b_id
                        );

                        $booking_datetime = strtotime($b['booking_date'] . ' ' . $b['booking_time']);
                        $is_past_booking  = ($booking_datetime <= time());
                        ?>
                        <tr class="hover:bg-amber-50/40 transition-colors">
                            <td class="p-3.5 font-bold text-[#382214]">#<?= $b_id ?></td>
                            <td class="p-3.5">
                                <div class="font-semibold"><?= date('d/m/Y', strtotime($b['booking_date'])) ?></div>
                                <div class="text-xs text-gray-500"><?= date('H:i', strtotime($b['booking_time'])) ?> น.</div>
                            </td>
                            <td class="p-3.5">
                                <div class="font-semibold"><?= htmlspecialchars($b['customer_name'] ?? 'Walk-in') ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($b['customer_phone'] ?? '-') ?></div>
                            </td>

                            <!-- คอลัมน์บริการที่เลือก -->
                            <td class="p-3.5">
                                <!-- เลือกหลายบริการ -->
                                <?php if (!empty($items)): ?>
                                    <ul class="list-disc list-inside text-base space-y-0.5">
                                        <?php foreach ($items as $item): ?>
                                            <li><?= htmlspecialchars($item['service_name']) ?> (<?= $item['duration'] ?> นาที)</li>
                                        <?php endforeach; ?>
                                    </ul>
                                <!-- เลือกบริการเดียว -->
                                <?php elseif (!empty($b['default_service_name'])): ?>
                                    <div class="text-base font-medium text-gray-800">
                                        <?= htmlspecialchars($b['default_service_name']) ?> (<?= $b['default_duration'] ?> นาที)
                                    </div>
                                <?php else: ?>
                                    <span class="text-base text-gray-400">ไม่ระบุบริการ</span>
                                <?php endif; ?>
                                
                                <!-- แสดงช่องทางชำระเงินเล็กๆ -->
                                <?php if ($b['status'] === 'completed' && !empty($b['payment_method'])): ?>
                                    <div class="mt-1 text-[14px] text-gray-500">
                                        ชำระโดย: <span class="font-semibold uppercase text-amber-800"><?= htmlspecialchars($b['payment_method']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- คอลัมน์หมอนวด -->
                            <td class="p-3.5 text-lg font-bold">
                                <?php if ($b['status'] === 'cancelled'): ?>
                                <?php elseif (!empty($b['staff_nickname'])): ?>
                                    <span>
                                        หมอ<?= htmlspecialchars($b['staff_nickname']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-700 rounded-lg border border-amber-200 font-semibold">
                                        ⚠️ ยังไม่เลือกหมอ
                                    </span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- คอลัมน์ราคา -->
                            <td class="p-3.5 font-bold text-[#047857]">
                                <?= number_format($total_price) ?> ฿
                            </td>
                            
                            <!-- คอลัมน์สถานะ -->
                            <td class="p-3.5">
                                <?php if ($b['status'] === 'confirmed'): ?>
                                    <span class="px-2.5 py-1 bg-amber-100 text-amber-800 rounded-full text-base font-semibold">Confirmed</span>
                                <?php elseif ($b['status'] === 'completed'): ?>
                                    <span class="px-2.5 py-1 bg-green-100 text-green-800 rounded-full text-base font-semibold">Completed</span>
                                <?php elseif ($b['status'] === 'cancelled'): ?>
                                    <span class="px-2.5 py-1 bg-red-100 text-red-800 rounded-full text-base font-semibold">Cancelled</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-gray-100 text-gray-800 rounded-full text-base font-semibold"><?= ucfirst($b['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- คอลัมม์จัดการ -->
                            <td class="p-3.5 text-center space-x-1">
                                <!-- เงื่อนไข 1: แสดงปุ่มแก้ไขตอนสถานะเป็น panding / confirmed -->
                                <?php if ($b['status'] !== 'completed' && $b['status'] !== 'cancelled'): ?>
                                    <button
                                        type="button"
                                        onclick='openEditBookingModal(
                                                    <?= htmlspecialchars(json_encode($b), ENT_QUOTES, "UTF-8") ?>, 
                                                    <?= htmlspecialchars(json_encode($items), ENT_QUOTES, "UTF-8") ?>,
                                                    <?= htmlspecialchars(json_encode($available_staffs_for_this_booking), ENT_QUOTES, "UTF-8") ?>
                                                )'
                                        class="px-3 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-ml font-medium transition-colors"
                                    >
                                        แก้ไข
                                    </button>
                                <?php endif; ?>

                                <!-- เงื่อนไข 2: กรณีชำระเงิน completed + transfer แสดงปุ่มอัปโหลดสลิป -->
                                <?php if ($b['status'] === 'completed' && ($b['payment_method'] ?? '') === 'transfer'): ?>
                                    <button
                                        type="button"
                                        onclick="openUploadSlipModal(<?= $b_id ?>, '<?= htmlspecialchars($b['slip_image'] ?? '') ?>')"
                                        class="px-3 py-1 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-ml font-medium transition-colors flex items-center gap-1 inline-flex"
                                    >
                                        <span><?= !empty($b['slip_image']) ? 'ดู/เปลี่ยนสลิป' : 'อัปโหลดสลิป' ?></span>
                                    </button>
                                <?php endif; ?>
                                
                                <!-- เตรียมข้อมูลส่งให้ openCompleteModal -->
                                <?php if ($b['status'] === 'confirmed'): 
                                    $service_names_str = !empty($items) 
                                        ? implode(', ', array_column($items, 'service_name')) 
                                        : ($b['default_service_name'] ?? 'ไม่ระบุบริการ');

                                    // เตรียมข้อมูลคูปอง
                                    $coupon_codes_raw = $b['coupon_code'] ?? '';
                                    $coupon_list = array_filter(array_map('trim', explode(',', $coupon_codes_raw)));
                                    $coupon_count = count($coupon_list);

                                    $has_face_massage_coupon = $coupon_count > 0 && !empty($items);
                                    foreach ($items as $item) {
                                        if ((int)$item['service_id'] !== 35 || (int)$item['coupon_id'] !== 3) {
                                            $has_face_massage_coupon = false;
                                            break;
                                        }
                                    }
                                    $coupon_discount = $has_face_massage_coupon
                                        ? $total_price
                                        : $coupon_count * 300;

                                    // ส่วนต่างคงเหลือที่ต้องเก็บเพิ่มจากลูกค้า กรณีใช้คูปองไทยนวด 1.5H
                                    $remaining_price = max(0, $total_price - $coupon_discount);
                                ?>
                                    <button
                                        type="button"
                                        onclick="openCompleteModal(
                                            <?= $b_id ?>, 
                                            <?= $total_price ?>, 
                                            <?= $coupon_discount ?>,
                                            <?= $remaining_price ?>,
                                            '<?= htmlspecialchars($service_names_str, ENT_QUOTES, 'UTF-8') ?>',
                                            '<?= htmlspecialchars($b['payment_method'] ?? '', ENT_QUOTES, 'UTF-8') ?>',
                                            '<?= htmlspecialchars($coupon_codes_raw, ENT_QUOTES, 'UTF-8') ?>'
                                        )"
                                        class="px-3 py-1 bg-blue-500 hover:bg-blue-600 text-white rounded-lg text-ml font-medium transition-colors"
                                    >
                                        ชำระเงิน
                                    </button>
                                <?php endif; ?>

                                <?php if ($b['status'] !== 'cancelled' && $b['status'] !== 'completed' && !$is_past_booking): ?>
                                    <button
                                        type="button"
                                        onclick='openCancelModal(<?= htmlspecialchars(json_encode($b), ENT_QUOTES, "UTF-8") ?>)'
                                        class="px-3 py-1 bg-red-100 hover:bg-red-200 text-red-700 rounded-lg text-ml font-medium transition-colors"
                                    >
                                        ยกเลิกคิว
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 1. MODAL EDIT BOOKING SERVICES & STAFF -->
    <div id="editBookingModal" class="modal-backdrop">
        <div class="modal-content bg-white p-6 rounded-2xl max-w-lg w-full shadow-2xl">
            <h3 class="text-lg font-bold text-[#382214] mb-3">แก้ไขบริการ / จัดสรรพนักงาน (การจอง #<span id="edit_booking_id_text"></span>)</h3>
                        
            <form action="admin-updatebook.php" method="POST" class="space-y-4 text-left">
                <input type="hidden" id="edit_booking_id" name="booking_id">

                <!-- เลือกพนักงานนวด -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">เลือก / เปลี่ยนพนักงานนวด:</label>
                    <select id="edit_staff_id" name="staff_id" class="w-full border p-2.5 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">-- ไม่ระบุ (ให้ร้านจัดสรร) --</option>
                        <?php foreach ($staffs as $st): ?>
                            <option value="<?= $st['staff_id'] ?>">
                                หมอ <?= htmlspecialchars($st['nickname'] ?? $st['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- เลือกรายการบริการ -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">เลือกบริการ (ติ๊กเลือกรายการที่ต้องการ):</label>
                    <div class="max-h-56 overflow-y-auto border p-3 rounded-xl space-y-2 bg-gray-50">
                        <?php foreach ($all_services as $srv): ?>
                            <label class="flex items-center gap-2 text-sm bg-white p-2 rounded-lg border border-gray-200 cursor-pointer hover:border-amber-400">
                                <input type="checkbox" name="service_ids[]" value="<?= $srv['id'] ?>" class="srv-checkbox w-4 h-4 text-[#382214]">
                                <span class="flex-grow font-medium text-gray-800"><?= htmlspecialchars($srv['name']) ?></span>
                                <span class="text-xs text-gray-500"><?= $srv['duration'] ?> นาที | <?= number_format($srv['price']) ?>฿</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('editBookingModal')" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl text-sm font-medium">ยกเลิก</button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-sm font-medium shadow-md">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2. MODAL COMPLETE PAYMENT -->
    <div id="completeModal" class="modal-backdrop">
        <div class="modal-content bg-white p-6 rounded-2xl max-w-sm w-full text-center shadow-2xl">
            <h3 class="text-lg font-bold text-[#382214] mb-1">ช่องทางการชำระเงิน</h3>
            <p class="text-sm text-gray-500 mb-4">การจองหมายเลข #<span id="complete_booking_id_text"></span></p>

            <form action="admin-completebook.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" id="complete_booking_id" name="booking_id">

                <div class="bg-amber-50 p-3.5 rounded-xl text-left space-y-1.5 border border-amber-200">
                    <div class="flex justify-between text-xs text-gray-600">
                        <span>ราคาบริการรวม:</span>
                        <span class="font-semibold"><span id="complete_original_price">0</span> บาท</span>
                    </div>
                    
                    <div id="coupon_discount_row" class="flex justify-between text-xs text-emerald-700 font-semibold hidden">
                        <span>หักส่วนลดคูปอง:</span>
                        <span>-<span id="complete_coupon_discount">0</span> บาท</span>
                    </div>

                    <div class="flex justify-between items-center text-sm font-bold text-[#382214] border-t border-amber-200/60 pt-1.5 mt-1">
                        <span>ยอดที่ต้องชำระหน้าร้าน:</span>
                        <span class="text-2xl font-extrabold text-[#047857]"><span id="complete_total_price">0</span> บาท</span>
                    </div>
                </div>

                <div class="text-left">
                    <label class="block text-sm font-semibold mb-1">ช่องทางชำระเงิน:</label>
                    <select name="payment_method" id="payment_method_select" onchange="handlePaymentMethodChange()" required class="w-full border p-2.5 rounded-xl text-sm bg-white">
                        <option value="cash">เงินสด</option>
                        <option value="transfer">โอนเงิน (PromptPay QR)</option>
                        <option value="credit">เครดิต</option>
                        <option value="coupon">คูปอง</option>
                    </select>
                </div>

                <!-- ส่วนแสดง QR Code สำหรับสแกนจ่าย -->
                <div id="qr_code_wrapper" class="hidden my-4 p-4 bg-gray-50 rounded-2xl border border-gray-200 text-center space-y-3">
                    <p class="text-base font-bold text-gray-600">สแกน QR Code เพื่อชำระเงิน</p>
                    <div class="flex justify-center">
                        <img id="promptpay_qr_img" src="" alt="PromptPay QR Code" class="w-48 h-48 rounded-lg shadow-md bg-white p-2 border border-gray-100">
                    </div>
                    <p class="hidden">ยอดเงิน: <span id="qr_amount_text">0</span> บาท</p>
                    <p class="text-sm text-amber-700 font-semibold">บริการ: <span id="qr_service_text" class="text-gray-800 font-normal">-</span></p>
                    
                    <!-- เพิ่มฟิลด์อัปโหลดสลิปย่อยในหน้ายืนยันการชำระเงิน -->
                    <div class="text-left pt-2 border-t border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-1">แนบสลิปการโอน :</label>
                        <input type="file" name="payment_slip" accept="image/*" class="w-full text-xs text-gray-500 border border-gray-300 rounded-lg p-1.5 bg-white">
                    </div>
                </div>

                <div id="coupon_code_wrapper" class="hidden text-left">
                    <label class="block text-sm font-bold text-gray-700 mb-1">รหัสคูปอง (Coupon Code):</label>
                    <input
                        type="text"
                        id="coupon_code_input"
                        name="coupon_code"
                        placeholder="กรอกรหัสคูปอง"
                        class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm uppercase bg-gray-100 text-gray-700 font-semibold focus:outline-none"
                    >
                    <p id="coupon_note_text" class="text-xs text-amber-800 mt-1">*คูปองถูกผูกกับรายการจองนี้อัตโนมัติ ไม่สามารถแก้ไขได้*</p>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="button" onclick="closeModal('completeModal')" class="w-1/2 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-medium">ยกเลิก</button>
                    <button type="submit" class="w-1/2 py-2.5 bg-[#047857] hover:bg-[#065f46] text-white rounded-xl text-sm font-bold shadow-md">ยืนยันรับชำระ</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2.1 MODAL UPLOAD SLIP (สำหรับอัปโหลดสลิปย้อนหลัง) -->
    <div id="uploadSlipModal" class="modal-backdrop">
        <div class="modal-content bg-white p-6 rounded-2xl max-w-sm w-full text-center shadow-2xl">
            <h3 class="text-xl font-bold text-[#382214] mb-1">สลิปการชำระเงิน</h3>
            <p class="text-base text-gray-500 mb-4">การจองหมายเลข #<span id="upload_slip_booking_id_text"></span></p>

            <form action="admin-uploadslip.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" id="upload_slip_booking_id" name="booking_id">

                <!-- ตัวอย่างรูปภาพเดิม (ถ้ามี) -->
                <div id="current_slip_preview_wrapper" class="hidden text-center">
                    <p class="text-sm font-semibold text-gray-500 mb-1">สลิปปัจจุบัน:</p>
                    <img id="current_slip_img" src="" alt="Slip Preview" class="w-68 max-h-68 object-contain mx-auto rounded-lg border border-gray-200 p-1 shadow-sm mb-3">
                </div>

                <div class="text-left">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">เลือกไฟล์รูปภาพสลิป:</label>
                    <input type="file" name="payment_slip" accept="image/*" required class="w-full text-sm text-gray-500 border border-gray-300 rounded-xl p-2 bg-amber-50/30">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="button" onclick="closeModal('uploadSlipModal')" class="w-1/2 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-medium">ปิด</button>
                    <button type="submit" class="w-1/2 py-2.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-sm font-bold shadow-md">บันทึกสลิป</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 3. MODAL CANCEL BOOKING CONFIRMATION -->
    <div id="cancelModal" class="modal-backdrop">
        <div class="modal-content bg-white p-6 rounded-2xl max-w-sm w-full text-center shadow-2xl">
            <div class="w-12 h-12 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-3 text-xl font-bold">
                ⚠️
            </div>
            <h3 class="text-lg font-bold text-[#382214] mb-1">ยืนยันการยกเลิกคิว</h3>
            <p class="text-ml text-gray-500 mb-4">คุณแน่ใจหรือไม่ว่าต้องการยกเลิกคิวจองของ</p>

            <div class="bg-red-50/60 rounded-xl p-3 mb-4 text-left border border-red-100 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">รหัสจอง:</span>
                    <span id="cancel_booking_id_text" class="font-bold text-[#382214]"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">ชื่อลูกค้า:</span>
                    <span id="cancel_customer_name_text" class="font-semibold text-gray-800"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">วัน-เวลา:</span>
                    <span id="cancel_datetime_text" class="font-semibold text-gray-800"></span>
                </div>
            </div>

            <form action="admin-cancelbook.php" method="POST" class="space-y-4">
                <input type="hidden" id="cancel_booking_id" name="booking_id">

                <div class="flex gap-2 pt-2">
                    <button type="button" onclick="closeModal('cancelModal')" class="w-1/2 py-2.5 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-xl text-sm font-medium transition-colors">
                        ย้อนกลับ
                    </button>
                    <button type="submit" class="w-1/2 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-bold shadow-md transition-colors">
                        ยืนยันยกเลิก
                    </button>
                </div>
            </form>
        </div>
    </div>

</section>
<script>
    function openEditBookingModal(booking, currentItems, availableStaffs) {
        const bookingId = booking.booking_id || booking.id || '';
        
        document.getElementById('edit_booking_id').value = bookingId;
        document.getElementById('edit_booking_id_text').innerText = bookingId;

        const staffSelect = document.getElementById('edit_staff_id');
        if (staffSelect && Array.isArray(availableStaffs)) {
            staffSelect.innerHTML = '<option value="">-- ไม่ระบุ (ให้ร้านจัดสรร) --</option>';

            let currentStaffIncluded = false;

            availableStaffs.forEach(st => {
                const opt = document.createElement('option');
                opt.value = st.staff_id;
                opt.textContent = `หมอ ${st.nickname || st.name}`;
                if (parseInt(st.staff_id) === parseInt(booking.staff_id)) {
                    opt.selected = true;
                    currentStaffIncluded = true;
                }
                staffSelect.appendChild(opt);
            });

            if (booking.staff_id && !currentStaffIncluded) {
                const opt = document.createElement('option');
                opt.value = booking.staff_id;
                opt.textContent = `หมอ ${booking.staff_nickname || booking.staff_name} (หมอคิวปัจจุบัน)`;
                opt.selected = true;
                staffSelect.insertBefore(opt, staffSelect.children[1]);
            }
        }

        const checkboxes = document.querySelectorAll('.srv-checkbox');
        checkboxes.forEach(cb => cb.checked = false);

        if (Array.isArray(currentItems) && currentItems.length > 0) {
            const currentServiceIds = currentItems.map(item => parseInt(item.service_id || item.id));
            checkboxes.forEach(cb => {
                if (currentServiceIds.includes(parseInt(cb.value))) {
                    cb.checked = true;
                }
            });
        } else if (booking.service_id) {
            checkboxes.forEach(cb => {
                if (parseInt(cb.value) === parseInt(booking.service_id)) {
                    cb.checked = true;
                }
            });
        }

        openModal('editBookingModal');
    }
    
    const PromptPay_ID = "0966343365";
    function openCompleteModal(bookingId, originalPrice, couponDiscount, remainingPrice, serviceNames, paymentMethod, couponCode) {
        document.getElementById('complete_booking_id').value = bookingId;
        document.getElementById('complete_booking_id_text').innerText = bookingId;
        
        // แสดงราคารวมเดิมก่อนหักส่วนลด
        document.getElementById('complete_original_price').innerText = Number(originalPrice).toLocaleString();
        
        const discountRow = document.getElementById('coupon_discount_row');
        if (couponDiscount > 0) {
            discountRow.classList.remove('hidden');
            document.getElementById('complete_coupon_discount').innerText = Number(couponDiscount).toLocaleString();
        } else {
            discountRow.classList.add('hidden');
        }

        // ยอดสุทธิ
        document.getElementById('complete_total_price').innerText = Number(remainingPrice).toLocaleString();
        
        const serviceSpan = document.getElementById('qr_service_text');
        if (serviceSpan) {
            serviceSpan.innerText = serviceNames || '-';
        }

        const modal = document.getElementById('completeModal');
        // เก็บยอดส่วนต่างคงเหลือไว้เจน QR Code
        modal.dataset.totalPrice = remainingPrice;

        // ตอนลูกค้าจองมีคูปองที่ใช้ไหม
        const hasAutoCoupon = (paymentMethod === 'coupon' || (couponCode && couponCode.trim() !== ''));
        modal.dataset.hasAutoCoupon = hasAutoCoupon ? 'true' : 'false';

        const select = document.getElementById('payment_method_select');
        const couponInput = document.getElementById('coupon_code_input');
        const couponOption = select.querySelector('option[value="coupon"]');
        if (couponOption) {
            couponOption.disabled = hasAutoCoupon && remainingPrice > 0;
        }

        // ถ้าจ่ายด้วยคูปองไม่มีเก็บเพิ่ม
        if (remainingPrice === 0 && hasAutoCoupon) {
            select.value = 'coupon';
        } else {
            // ถ้ามีส่วนต่าง ให้ Default เป็น เงินสด ให้แอดมินเลือกเก็บเงิน
            select.value = 'cash'; 
        }
        
        // ถ้าคูปองจ่ายหน้าร้าน
        if (couponInput) {
            couponInput.value = couponCode || '';
        }

        handlePaymentMethodChange();
        openModal('completeModal');
    }

    function handlePaymentMethodChange() {
        const select = document.getElementById('payment_method_select');
        const qrWrapper = document.getElementById('qr_code_wrapper');
        const couponWrapper = document.getElementById('coupon_code_wrapper');
        const modal = document.getElementById('completeModal');
        const couponInput = document.getElementById('coupon_code_input');
        const couponNote = document.getElementById('coupon_note_text');
        
        const totalPrice = modal.dataset.totalPrice || 0;
        const isAutoCoupon = (modal.dataset.hasAutoCoupon === 'true');

        // จัดการแสดงผลช่องคูปอง
        if (select.value === 'coupon') {
            couponWrapper.classList.remove('hidden');
            
            if (isAutoCoupon) {
                // คิวที่มีคูปองผูกมาแล้ว -> ล็อกห้ามแก้
                if (couponInput) {
                    couponInput.readOnly = true;
                    couponInput.required = false;
                    couponInput.className = "w-full border border-gray-300 rounded-xl px-3 py-2 text-sm uppercase bg-gray-100 text-gray-700 font-semibold focus:outline-none cursor-not-allowed";
                }
                if (couponNote) {
                    couponNote.innerText = "*คูปองถูกผูกกับรายการจองนี้อัตโนมัติ ไม่สามารถแก้ไขได้*";
                }
            } else {
                // ลูกค้าจ่ายคูปองหน้าร้าน -> ให้พิมพ์รหัสคูปองได้
                if (couponInput) {
                    couponInput.readOnly = false;
                    couponInput.required = true;
                    couponInput.className = "w-full border border-gray-300 rounded-xl px-3 py-2 text-sm uppercase bg-white text-gray-800 font-semibold focus:outline-none focus:ring-2 focus:ring-[#047857]";
                }
                if (couponNote) {
                    couponNote.innerText = "*กรุณากรอกรหัสคูปองที่ต้องการใช้ชำระ*";
                }
            }
        } else {
            couponWrapper.classList.add('hidden');
            if (couponInput) {
                couponInput.value = '';
                couponInput.required = false;
            }
        }

        // จัดการแสดงผล QR โอนเงิน
        if (select.value === 'transfer') {
            qrWrapper.classList.remove('hidden');
            document.getElementById('qr_amount_text').innerText = Number(totalPrice).toLocaleString();
            
            const qrUrl = `https://promptpay.io/${PromptPay_ID}/${totalPrice}.png`;
            document.getElementById('promptpay_qr_img').src = qrUrl;
        } else {
            qrWrapper.classList.add('hidden');
            document.getElementById('promptpay_qr_img').src = '';
        }
    }

    function openUploadSlipModal(bookingId, slipImage) {
        document.getElementById('upload_slip_booking_id').value = bookingId;
        document.getElementById('upload_slip_booking_id_text').innerText = bookingId;

        const previewWrapper = document.getElementById('current_slip_preview_wrapper');
        const slipImg = document.getElementById('current_slip_img');

        if (slipImage && slipImage !== '') {
            slipImg.src = 'uploads/slips/' + slipImage;
            previewWrapper.classList.remove('hidden');
        } else {
            previewWrapper.classList.add('hidden');
            slipImg.src = '';
        }

        openModal('uploadSlipModal');
    }

    function openCancelModal(booking) {
        if (!booking) return;

        const bookingId = booking.booking_id || booking.id || '';
        
        const idInput = document.getElementById('cancel_booking_id');
        if (idInput) idInput.value = bookingId;

        const idText = document.getElementById('cancel_booking_id_text');
        if (idText) idText.innerText = `#${bookingId}`;

        const nameText = document.getElementById('cancel_customer_name_text');
        if (nameText) nameText.innerText = booking.customer_name || 'Walk-in';

        const datetimeText = document.getElementById('cancel_datetime_text');
        if (datetimeText && booking.booking_date) {
            const dateParts = booking.booking_date.split('-');
            const formattedDate = dateParts.length === 3 ? `${dateParts[2]}/${dateParts[1]}/${dateParts[0]}` : booking.booking_date;
            const formattedTime = booking.booking_time ? booking.booking_time.substring(0, 5) : '';
            
            datetimeText.innerText = `${formattedDate} เวลา ${formattedTime} น.`;
        }

        openModal('cancelModal');
    }
</script>