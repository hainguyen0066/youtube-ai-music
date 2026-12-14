use std::env;
use std::f64::consts::PI;
use std::fs;
use std::time::Instant;

fn fold_vietnamese(input: &str) -> String {
    let mut out = String::with_capacity(input.len());
    for ch in input.chars() {
        let mapped = match ch {
            'á' | 'à' | 'ả' | 'ã' | 'ạ' | 'ă' | 'ắ' | 'ằ' | 'ẳ' | 'ẵ' | 'ặ' | 'â' | 'ấ' | 'ầ' | 'ẩ' | 'ẫ' | 'ậ'
            | 'Á' | 'À' | 'Ả' | 'Ã' | 'Ạ' | 'Ă' | 'Ắ' | 'Ằ' | 'Ẳ' | 'Ẵ' | 'Ặ' | 'Â' | 'Ấ' | 'Ầ' | 'Ẩ' | 'Ẫ' | 'Ậ' => 'a',
            'é' | 'è' | 'ẻ' | 'ẽ' | 'ẹ' | 'ê' | 'ế' | 'ề' | 'ể' | 'ễ' | 'ệ'
            | 'É' | 'È' | 'Ẻ' | 'Ẽ' | 'Ẹ' | 'Ê' | 'Ế' | 'Ề' | 'Ể' | 'Ễ' | 'Ệ' => 'e',
            'í' | 'ì' | 'ỉ' | 'ĩ' | 'ị' | 'Í' | 'Ì' | 'Ỉ' | 'Ĩ' | 'Ị' => 'i',
            'ó' | 'ò' | 'ỏ' | 'õ' | 'ọ' | 'ô' | 'ố' | 'ồ' | 'ổ' | 'ỗ' | 'ộ' | 'ơ' | 'ớ' | 'ờ' | 'ở' | 'ỡ' | 'ợ'
            | 'Ó' | 'Ò' | 'Ỏ' | 'Õ' | 'Ọ' | 'Ô' | 'Ố' | 'Ồ' | 'Ổ' | 'Ỗ' | 'Ộ' | 'Ơ' | 'Ớ' | 'Ờ' | 'Ở' | 'Ỡ' | 'Ợ' => 'o',
            'ú' | 'ù' | 'ủ' | 'ũ' | 'ụ' | 'ư' | 'ứ' | 'ừ' | 'ử' | 'ữ' | 'ự'
            | 'Ú' | 'Ù' | 'Ủ' | 'Ũ' | 'Ụ' | 'Ư' | 'Ứ' | 'Ừ' | 'Ử' | 'Ữ' | 'Ự' => 'u',
            'ý' | 'ỳ' | 'ỷ' | 'ỹ' | 'ỵ' | 'Ý' | 'Ỳ' | 'Ỷ' | 'Ỹ' | 'Ỵ' => 'y',
            'đ' | 'Đ' => 'd',
            other => other.to_ascii_lowercase(),
        };
        out.push(mapped);
    }
    out
}

/// Input file format: one track per line: `id\tgenre\ttitle\tartist`
fn cmd_search(args: &[String]) {
    let file_path = match args.get(2) {
        Some(p) => p,
        None => {
            eprintln!("Missing tracks file");
            std::process::exit(1);
        }
    };
    let query_raw = args.get(3).map(|s| s.as_str()).unwrap_or("");
    let genre_filter = args.get(4).map(|s| s.as_str()).unwrap_or("all");

    let t0 = Instant::now();
    let content = fs::read_to_string(file_path).unwrap_or_default();
    let query = fold_vietnamese(query_raw.trim());
    let terms: Vec<&str> = query.split_whitespace().collect();

    let mut scored: Vec<(i32, String)> = Vec::new();

    for line in content.lines() {
        let mut parts = line.splitn(4, '\t');
        let id = parts.next().unwrap_or("").trim();
        let genre = parts.next().unwrap_or("").trim();
        let title = parts.next().unwrap_or("");
        let artist = parts.next().unwrap_or("");
        if id.is_empty() {
            continue;
        }
        if genre_filter != "all" && !genre.eq_ignore_ascii_case(genre_filter) {
            continue;
        }

        if terms.is_empty() {
            scored.push((100, id.to_string()));
            continue;
        }

        let hay_title = fold_vietnamese(title);
        let hay_artist = fold_vietnamese(artist);
        let hay_genre = fold_vietnamese(genre);

        let mut score = 0;
        let mut matched_all = true;
        for term in &terms {
            if hay_title.contains(term) {
                score += 10;
            } else if hay_artist.contains(term) {
                score += 6;
            } else if hay_genre.contains(term) {
                score += 4;
            } else {
                matched_all = false;
                break;
            }
        }
        if matched_all {
            scored.push((score, id.to_string()));
        }
    }

    scored.sort_by(|a, b| b.0.cmp(&a.0));
    let elapsed_ms = t0.elapsed().as_secs_f64() * 1000.0;
    let ids_json: Vec<String> = scored.iter().map(|(_, id)| id.clone()).collect();

    println!(
        "{{\"ok\":true,\"rust_ms\":{:.3},\"count\":{},\"ids\":[{}]}}",
        elapsed_ms,
        ids_json.len(),
        ids_json.join(",")
    );
}

fn cmd_benchmark(args: &[String]) {
    let samples: usize = args.get(2).and_then(|s| s.parse().ok()).unwrap_or(441_000);
    let t0 = Instant::now();
    let mut acc = 0.0_f64;
    for i in 0..samples {
        let t = i as f64 / 44_100.0;
        let s1 = (2.0 * PI * 220.0 * t).sin();
        let s2 = (2.0 * PI * 330.0 * t + s1 * 0.5).sin();
        acc += (s1 * 0.6 + s2 * 0.4).tanh();
    }
    let elapsed_ms = t0.elapsed().as_secs_f64() * 1000.0;
    println!(
        "{{\"ok\":true,\"samples\":{},\"rust_ms\":{:.3},\"checksum\":{:.4}}}",
        samples, elapsed_ms, acc
    );
}

fn main() {
    let args: Vec<String> = env::args().collect();
    match args.get(1).map(|s| s.as_str()) {
        Some("search") => cmd_search(&args),
        Some("benchmark") => cmd_benchmark(&args),
        _ => {
            eprintln!("Usage: rust-music-engine <search|benchmark> ...");
            std::process::exit(1);
        }
    }
}
