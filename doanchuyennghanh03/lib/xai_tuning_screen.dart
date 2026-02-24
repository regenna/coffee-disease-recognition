import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:http_parser/http_parser.dart';
import 'package:image_picker/image_picker.dart';

/// ====== MODEL RESPONSE (khớp backend FastAPI) ======
class XaiPredictionResponse {
  final String predictedClass;
  final double confidence;
  final Uint8List? heatmapImage; // base64 -> bytes
  final Uint8List? lesionOverlay; // base64 -> bytes
  final Map<String, double> allPredictions;
  final double processingTimeMs;
  final String xaiMethod;

  XaiPredictionResponse({
    required this.predictedClass,
    required this.confidence,
    required this.heatmapImage,
    required this.lesionOverlay,
    required this.allPredictions,
    required this.processingTimeMs,
    required this.xaiMethod,
  });

  factory XaiPredictionResponse.fromJson(Map<String, dynamic> json) {
    Uint8List? _decode(String? b64) =>
        (b64 == null || b64.isEmpty) ? null : base64Decode(b64);

    final preds = <String, double>{};
    final raw = (json['all_predictions'] as Map?) ?? {};
    for (final e in raw.entries) {
      preds['${e.key}'] = (e.value as num).toDouble();
    }

    return XaiPredictionResponse(
      predictedClass: json['predicted_class'] as String,
      confidence: (json['confidence'] as num).toDouble(),
      heatmapImage: _decode(json['heatmap_image'] as String?),
      lesionOverlay: _decode(json['lesion_overlay'] as String?),
      allPredictions: preds,
      processingTimeMs: (json['processing_time_ms'] as num?)?.toDouble() ?? 0.0,
      xaiMethod: (json['xai_method'] as String?) ?? 'auto',
    );
  }
}

/// ====== MODEL INFO FROM /models ======
class ModelInfo {
  final String name;
  final String path;
  final bool loaded;
  final List<int>? inputSize;
  final int? numClasses;

  ModelInfo({
    required this.name,
    required this.path,
    required this.loaded,
    this.inputSize,
    this.numClasses,
  });

  factory ModelInfo.fromJson(Map<String, dynamic> j) => ModelInfo(
    name: j['name'],
    path: j['path'],
    loaded: j['loaded'] == true,
    inputSize: (j['input_size'] is List)
        ? (j['input_size'] as List).cast<int>()
        : null,
    numClasses: (j['num_classes'] as num?)?.toInt(),
  );
}

/// ====== SIMPLE API CLIENT ======
class XaiApiService {
  final String baseUrl;
  XaiApiService(this.baseUrl);

  Future<List<ModelInfo>> fetchModels() async {
    final res = await http
        .get(Uri.parse('$baseUrl/models'))
        .timeout(const Duration(seconds: 10));
    if (res.statusCode != 200) throw Exception('GET /models failed');
    final data = jsonDecode(res.body) as Map<String, dynamic>;
    final list = (data['models'] as List)
        .cast<Map>()
        .map((m) => ModelInfo.fromJson(m.cast<String, dynamic>()))
        .toList();
    return list;
  }

  Future<Map<String, dynamic>> predictXaiMulti({
    required File file,
    required List<String> models,
    String method = 'auto',
  }) async {
    final req = http.MultipartRequest(
      'POST',
      Uri.parse('$baseUrl/predict_xai_multi'),
    );
    req.fields['method'] = method;
    for (final m in models) req.fields['models'] = m;
    req.files.add(
      await http.MultipartFile.fromPath(
        'image',
        file.path,
        contentType: MediaType('image', 'jpeg'),
      ),
    );
    final streamed = await req.send();
    final res = await http.Response.fromStream(streamed);
    if (res.statusCode != 200) {
      throw Exception('POST /predict_xai_multi failed: ${res.statusCode}');
    }
    return jsonDecode(res.body) as Map<String, dynamic>;
  }
}

/// ====== UI: XAI Tuning Screen ======
class XaiTuningScreen extends StatefulWidget {
  const XaiTuningScreen({super.key, this.baseUrl = 'http://10.0.2.2:8000'});
  final String baseUrl;

  @override
  State<XaiTuningScreen> createState() => _XaiTuningScreenState();
}

class _XaiTuningScreenState extends State<XaiTuningScreen> {
  late final XaiApiService api = XaiApiService(widget.baseUrl);

  // image input
  File? _pickedFile;
  String _filename = 'leaf.jpg';

  // XAI params
  String _method = 'auto';
  final _methods = const [
    'auto',
    'gradcam',
    'gradcam_pp',
    'scorecam',
    'lime',
    'occlusion',
  ];

  // models
  List<ModelInfo> _models = [];
  final Set<String> _selectedModels = {};
  bool _loadingModels = false;

  // results
  Map<String, XaiPredictionResponse> _compareItems = {};
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    _loadModels();
  }

  Future<void> _loadModels() async {
    setState(() => _loadingModels = true);
    try {
      _models = await api.fetchModels();
      if (_models.isNotEmpty) {
        _selectedModels.clear();
        _selectedModels.add(_models.first.name);
      }
    } finally {
      if (mounted) setState(() => _loadingModels = false);
    }
  }

  Future<void> _pickImage() async {
    final picker = ImagePicker();
    final x = await picker.pickImage(source: ImageSource.gallery);
    if (x == null) return;
    final file = File(x.path);
    setState(() {
      _pickedFile = file;
      _filename = x.name;
      _compareItems.clear();
    });
  }

  Future<void> _runXai() async {
    if (_pickedFile == null || _selectedModels.isEmpty) return;
    setState(() => _loading = true);
    try {
      final res = await api.predictXaiMulti(
        file: _pickedFile!,
        models: _selectedModels.toList(),
        method: _method,
      );
      final Map<String, dynamic> results = (res['results'] as Map)
          .cast<String, dynamic>();
      _compareItems = results.map((modelName, payload) {
        final r = XaiPredictionResponse.fromJson(
          payload.cast<String, dynamic>(),
        );
        return MapEntry(modelName, r);
      });
      setState(() {});
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Lỗi: $e')));
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Widget _modelSelector() {
    if (_loadingModels) return const Center(child: CircularProgressIndicator());
    if (_models.isEmpty) return const Text('Không tìm thấy mô hình nào');
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: _models.map((m) {
        final picked = _selectedModels.contains(m.name);
        return FilterChip(
          label: Text(m.name),
          selected: picked,
          onSelected: (v) {
            setState(() {
              if (v) {
                _selectedModels.add(m.name);
              } else {
                _selectedModels.remove(m.name);
              }
            });
          },
        );
      }).toList(),
    );
  }

  Widget _comparisonGrid() {
    if (_compareItems.isEmpty) return const SizedBox.shrink();
    final entries = _compareItems.entries.toList();
    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: entries.length,
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
        childAspectRatio: 0.72,
      ),
      itemBuilder: (_, i) {
        final name = entries[i].key;
        final r = entries[i].value;
        return Card(
          elevation: 2,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(name, style: const TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 4),
                Text('Predict: ${r.predictedClass}'),
                Text('Conf: ${r.confidence.toStringAsFixed(3)}'),
                Text('XAI: ${r.xaiMethod}'),
                Text('Time: ${r.processingTimeMs.toStringAsFixed(0)} ms'),
                const SizedBox(height: 8),
                if (r.heatmapImage != null) ...[
                  const Text(
                    'Heatmap',
                    style: TextStyle(fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 4),
                  Expanded(
                    child: Image.memory(r.heatmapImage!, fit: BoxFit.contain),
                  ),
                ] else
                  const Spacer(),
                const SizedBox(height: 6),
                if (r.lesionOverlay != null) ...[
                  const Text(
                    'Lesion',
                    style: TextStyle(fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 4),
                  SizedBox(
                    height: 120,
                    child: Image.memory(r.lesionOverlay!, fit: BoxFit.contain),
                  ),
                ],
              ],
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('XAI – Multi-model')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            children: [
              ElevatedButton.icon(
                onPressed: _pickImage,
                icon: const Icon(Icons.image),
                label: const Text('Chọn ảnh'),
              ),
              const SizedBox(width: 12),
              ElevatedButton.icon(
                onPressed: _runXai,
                icon: const Icon(Icons.play_arrow),
                label: const Text('Chạy XAI'),
              ),
            ],
          ),
          const SizedBox(height: 12),
          _modelSelector(),
          const SizedBox(height: 16),
          if (_pickedFile != null) ...[
            const Text(
              'Ảnh gốc',
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 6),
            Image.file(_pickedFile!, fit: BoxFit.contain),
            const SizedBox(height: 16),
          ],
          _comparisonGrid(),
          if (_loading) const LinearProgressIndicator(),
        ],
      ),
    );
  }
}
