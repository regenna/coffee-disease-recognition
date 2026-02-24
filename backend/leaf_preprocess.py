# leaf_preprocess.py
import numpy as np
from PIL import Image
from rembg import remove, new_session
import io

class LeafPreprocessor:
    def __init__(self, mode="white_bg", debug=False):
        """
        Sử dụng AI (U2NET) để tách nền.
        mode: 
          - "white_bg": Nền trắng (tốt nhất cho model nhận diện)
          - "black_bg": Nền đen
          - "crop_only": Chỉ cắt khung, giữ nền trong suốt
        """
        self.mode = mode
        self.debug = debug
        # Khởi tạo session để tăng tốc độ xử lý
        try:
            self.session = new_session(model_name="u2net") 
        except Exception as e:
            print(f"[LeafPreprocessor] Warning: Không thể tải model u2net. Lỗi: {e}")
            self.session = None

    def _process_rembg(self, img_rgb):
        if self.session is None:
            # Fallback nếu chưa load được session
            return Image.fromarray(img_rgb)
            
        img_pil = Image.fromarray(img_rgb)
        # Tách nền -> Trả về RGBA
        result_pil = remove(img_pil, session=self.session)
        return result_pil

    def _convert_to_background(self, img_rgba_pil):
        # Tạo nền màu (Trắng/Đen)
        background_color = (255, 255, 255) if self.mode == "white_bg" else (0, 0, 0)
        new_img = Image.new("RGB", img_rgba_pil.size, background_color)
        # Dán ảnh đã tách nền lên
        new_img.paste(img_rgba_pil, (0, 0), img_rgba_pil)
        return np.array(new_img)

    def _crop_tight(self, img_rgba_pil):
        # Cắt bỏ khoảng trống thừa xung quanh
        bbox = img_rgba_pil.getbbox() 
        if bbox:
            return img_rgba_pil.crop(bbox)
        return img_rgba_pil

    def __call__(self, img_input):
        try:
            # 1. Tách nền bằng AI
            img_rgba = self._process_rembg(img_input)
            
            # 2. Cắt gọn
            img_cropped_rgba = self._crop_tight(img_rgba)
            
            # 3. Xử lý hậu cảnh
            if self.mode in ["white_bg", "black_bg"]:
                final_img = self._convert_to_background(img_cropped_rgba)
            else:
                final_img = np.array(img_cropped_rgba.convert("RGB"))

            # Tạo mask giả (alpha channel)
            alpha = np.array(img_cropped_rgba)[:, :, 3]
            
            if self.debug:
                print(f"[LeafPreprocessor AI] Done. Output size: {final_img.shape}")

            return final_img, alpha

        except Exception as e:
            print(f"[LeafPreprocessor AI] Error: {e}")
            return img_input, None