<?php
return ['max_kb'=>20480,'max_files'=>10,'max_text'=>1000000,'max_sections'=>200,'max_zip_bytes'=>52428800,'ocr_model'=>env('DOCUMENT_IMPORT_OCR_MODEL',env('MISHAL_MODEL','gpt-4o-mini'))];
