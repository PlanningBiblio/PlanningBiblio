/**
Description :
Fichier contenant les principales fonctions JavaScript

Cette page est appelée par les fichiers include/header.php, setup/header.php et planning/poste/menudiv.php
*/

//	---------------------------		Fonctions communes		------------------------	//
function annuler(nb){
  if(opener){
    opener.window.location.reload(false);
    window.close();
  }
  else{
	  history.go(-nb);
  }
}

// Fonction permettant d'afficher les heures correspondantes à chaque tableau d'emploi du temps
// lors de la modification d'un select ou au chargement d'une page
function calculHeures(object,num,form,tip,numero){
  // Num : si horaires prédéfinis, 2 tableaux, num = null ou 2
  // Numero : numéro du tableau, en fonction de la variable $config['nb_semaine'], on peut avoir jusqu'à 3 tableaux
  // tip : Affichage qui sera mis à jour
  debut=numero*7;
  fin=debut+7;

  heures=0;
  elements=document.forms[form].elements;
  
  for(i=debut;i<fin;i++){
    if(elements["temps"+num+"["+i+"][0]"]){
      heure0=elements["temps"+num+"["+i+"][0]"].value;
      heure1=elements["temps"+num+"["+i+"][1]"].value;
      heure2=elements["temps"+num+"["+i+"][2]"].value;
      heure3=elements["temps"+num+"["+i+"][3]"].value;
      
      heure5 = null;
      heure6 = null;
      if(elements["temps"+num+"["+i+"][5]"] != undefined){
        heure5=elements["temps"+num+"["+i+"][5]"].value;
        heure6=elements["temps"+num+"["+i+"][6]"].value;
      }
    }
    else{
      heure0=$("#temps"+num+"_"+i+"_0").text().replace("h",":");
      heure1=$("#temps"+num+"_"+i+"_1").text().replace("h",":");
      heure2=$("#temps"+num+"_"+i+"_2").text().replace("h",":");
      heure5=$("#temps"+num+"_"+i+"_5").text().replace("h",":");
      heure6=$("#temps"+num+"_"+i+"_6").text().replace("h",":");
      heure3=$("#temps"+num+"_"+i+"_3").text().replace("h",":");
    }
    breaktime = $('#break'+num+'_'+i).data('break');
    breaktime = breaktime ? breaktime : '00:00';
    hm = breaktime.split(':');
    breaktime = (parseInt(hm[0]) + (hm[1] / 60))
    
    
  /**
   * Tableau affichant les différentes possibilités
   * NB : le paramètre heures[4] est utilisé pour l'affectation du site. Il n'est pas utile ici
   * NB : la 2ème pause n'est pas implémentée depuis le début, c'est pourquoi les paramètres heures[5] et heures[6] viennent s'intercaler avant $heure[3]
   *
   *    Heure 0     Heure 1     Heure 2     Heure 5     Heure 6     Heure 3
   * 1                           [ tableau vide]
   * 2    |-----------|           |-----------|           |-----------|   
   * 3    |-----------|           |-----------------------------------|   
   * 4    |-----------|                                   |-----------|
   * 5    |-----------|
   * 6    |-----------------------------------|           |-----------|   
   * 7    |-----------------------------------|
   * 8    |-----------------------------------------------------------|
   * 9                            |-----------|
   * 10                           |-----------------------------------|
   */

    // Constitution des groupes de plages horaires
    var diff=0;
    var tab = new Array();
    
    // 1er créneau : cas N° 2; 3; 4; 5
    if (heure0 && heure1) {
      tab.push(new Array(heure0, heure1));
    
    // 1er créneau fusionné avec le 2nd : cas N° 6 et 7
    } else if (heure0 && heure5) {
      tab.push(new Array(heure0, heure5));
    
    // Journée complète : cas N° 8
    } else if (heure0 && heure3) {
      tab.push(new Array(heure0, heure3));
    }
    
    // 2ème créneau : cas N° 1 et 9
    if (heure2 &&  heure5) {
      tab.push(new Array(heure2, heure5));
      
    // 2ème créneau fusionné au 3ème : cas N° 3 et 10
    } else if (heure2 && heure3) {
      tab.push(new Array(heure2, heure3));
    }
    
    // 3ème créneau : cas N° 2; 4; 6
    if (heure6 && heure3) {
      tab.push(new Array(heure6, heure3));
    }

    
    for(j in tab){
      diff += diffMinutes(tab[j][0],tab[j][1]);
    }

    if (breaktime !== 'undefined' && breaktime > 0) {
        diff = diff - (breaktime * 60);
    }
    
    heures+=diff;
    
    // Affichage du nombre d'heure pour chaque ligne
    if(diff){
      $("#heures"+num+"_"+numero+"_"+(i+1)).html(heure4(diff/60));
    }
      
  }
  heures=heure4(heures/60);
  $("#"+tip).text(heures);
  
}

function ctrl_form(champs){
  erreur=false;
  tab=champs.split(",");
  champs=new Array();
  for(i=0;i<tab.length;i++){
    if(!document.getElementById(tab[i]).value){
      champs.push(tab[i]);
      erreur=true;
    }
  }
  if(erreur){
    champs.join(",");
    alert("Les champs \""+champs+"\" sont obligatoires.");
    return false;
  }
  else
    return true;
}

function date_range_validation(date1_value, date2_value, strict=false) {
  // Checks the validity of a date range
  var format = Translator.trans('MM/DD/YYYY');
  var date1 = dayjs(date1_value, format)
  var date2 = dayjs(date2_value, format)
  if (strict){
    return (date2.diff(date1, 'day') > 0);
  }
  return (date2.diff(date1, 'day') >= 0);
}
  
function dateFr(date){
  if(date.indexOf("-")>0){
    tab=date.split("-");
    date=tab[2]+"/"+tab[1]+"/"+tab[0];
  }else{
    tab=date.split("/");
    date=tab[2]+"-"+tab[1]+"-"+tab[0];
  }
  return date;
}

/** @function dateFrToICSGMT
 * @param string date : date au format DD/MM/YYYY HH:mm:ss
 * @return string date au format YYYYMMDDTHHmmssZ
 * Convertit une date au format FR sur le fuseau horaire local (navigateur) en date au format ICS sur le fuseau horaire GMT
 */
function dateFrToICSGMT(date){

  if(date == null){
    return null;
  }

  var d = new Date(date.replace(/(\d*)\/(\d*)\/(\d*)(.*)/,"$2/$1/$3$4"));
  var offset = d.getTimezoneOffset();
  d.setMinutes(d.getMinutes() + offset);

  date = d.getFullYear().toString()
    +('0' + (d.getMonth()+1)).slice(-2)
    +('0' + d.getDate()).slice(-2)
    +'T'
    +('0' + d.getHours()).slice(-2)
    +('0' + d.getMinutes()).slice(-2)
    +('0' + d.getSeconds()).slice(-2)
    +'Z';

  return date;
}

/** @function dateICSGMTToFr
 * @param string date : date au format YYYYMMDDTHHmmssZ
 * @return string date au format DD/MM/YYYY HH:mm:ss
 * Convertit une date au format ICS sur le fuseau horaire GMT en date au format FR sur le fuseau horaire local (navigateur)
 */
function dateICSGMTToFr(date){

  if(date == null){
    return null;
  }

  var d = new Date(date.replace(/(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})Z/,"$2/$3/$1 $4:$5:$6"));
  var offset = d.getTimezoneOffset();

  d.setMinutes(d.getMinutes() - offset);

  date = ('0' + d.getDate()).slice(-2)+'/'
    +('0' + (d.getMonth()+1)).slice(-2)+'/'
    +d.getFullYear()+' '
    +('0' + d.getHours()).slice(-2)+':'
    +('0' + d.getMinutes()).slice(-2)+':'
    +('0' + d.getSeconds()).slice(-2);

  return date;
}

function daysInMonth(month,year) {
  return new Date(year, month, 0).getDate();
}

function decompte(dcpt){
  var affiche = '';
	dcpt=parseInt(dcpt);
     
  if(dcpt > 1){
    var affiche = 'Veuillez réessayer dans '+dcpt+' secondes';
  }else{
    var affiche = 'Veuillez réessayer dans '+dcpt+' seconde';
  }
	if(dcpt > 0){
  	$("#chrono").text(affiche);
		dcpt--;
		setTimeout('decompte('+dcpt+')', 1000);
	}else{
		$("#chrono").hide();
		$("#link").show();
	}
}


function padding20(elem) {
    if(elem.val() == 2) {
      elem.parent('div').prev('span').addClass('ps-4');
    }
    else {
      elem.parent('div').prev('span').removeClass('ps-4');
    }
}

function addAbsenceDocument(id) {
    var file_data = $('#documentFile').prop('files')[0];
    if (!file_data) { alert('Vous devez sélectionner un fichier.'); return false; }
    var form_data = new FormData();
    form_data.append('documentFile', file_data);
    form_data.append('_token', $('#_token').val());
    $.ajax({
        url: url('absences/document/' + id),
        dataType: 'json',
        type: 'POST',
        cache: false,
        contentType: false,
        processData: false,
        data: form_data,
        success: function(id) {
            refreshAbsenceDocumentList(id);
            $('#documentFile').val('');
            return false;
        }.bind(this, id),
        error: function(jqXHR) {
            if (jqXHR.responseJSON && jqXHR.responseJSON.errors) {
                const message = jqXHR.responseJSON.errors.join("\n");
                alert(message);
            } else if (jqXHR.status === 413) {
                alert(Translator.trans('The file was too big'));
            } else {
                alert(Translator.trans('An error occured'));
            }
            $('#documentFile').val('');
        }
    });
}

function refreshAbsenceDocumentList(id) {
        $.ajax({
            url: url('absences/documents/' + id),
            dataType: 'json',
            type: 'GET',
            success: function(docs) {
                listDiv = document.createElement('div');
                listDiv.id = 'documentsList';
                listDiv.classList.add('col-6');

                const docTemplate = document.createElement('template');
                docTemplate.innerHTML = `
                    <div class="row gx-5">
                        <div class="col-6">
                            <a type="link" class="btn btn-link text-start"></a>
                        </div>
                        <div class="col-auto ps-0">
                            <button type="button" class="btn btn-link text-start">Supprimer</button>
                        </div>
                    </div>
                `;
                for (const doc of docs) {
                    const docDiv = docTemplate.content.firstElementChild.cloneNode(true);
                    docDiv.id = `document_${doc.id}`;
                    docDiv.querySelector('a').href = url(`absences/document/${doc.id}`);
                    docDiv.querySelector('a').innerText = doc.filename;
                    docDiv.querySelector('button').addEventListener('click', () => { deleteAbsenceDocument(doc.id); });
                    listDiv.append(docDiv);
                }
                $("#documentsList").replaceWith(listDiv);
                return false;
            },
            error: function(jqXHR) {
                stackAlert(ajaxErrorMessage(jqXHR), 'error');
            }
        });
}

function deleteAbsenceDocument(id) {
    if (confirm("Êtes vous sûr(e) de vouloir supprimer ce document ?")) {
        $.ajax({
            url: url('absences/document/' + id + '/delete'),
            dataType: 'json',
            type: 'POST',
            data: {_token: $('#_token').val()},
            success: function(id) {
                $("#document_" + id).fadeOut("normal", function() {
                    $(this).remove();
                });
                return false;
            }.bind(this, id),
            error: function(jqXHR) {
                stackAlert(ajaxErrorMessage(jqXHR), 'error');
            }
        });
    }
}

function deleteAbsenceInfo(id) {
    deleteAjax(id, 'absences/info/delete', 'Êtes vous sûr(e) de vouloir supprimer cette information ?', 'absences/info');
}

function deleteAbsenceBlock(id) {
    deleteAjax(id, 'absence/block/delete', 'Êtes-vous sûr(e) de vouloir supprimer ce blocage ?', 'absence/block');
}

function deleteAdminInfo(id) {
    deleteAjax(id, 'admin/info/delete', 'Êtes vous sûr(e) de vouloir supprimer cette information ?', 'admin/info');
}

function deleteAjax(id, route, message, redirectTo) {
    if (confirm(message)) {
        $.ajax({
            url: url(route),
            type: 'POST',
            dataType: 'json',
            data: {id: id, _token: $('#_token').val()},
            success: function(result) {
                window.location.href = url(redirectTo);
            },
            error: function(result){
              stackAlert('An error occurred during deletion', 'error');
            }
        });
    }
}

function diffMinutes(debut,fin){		// Calcul la différence en minutes entre 2 heures (formats H:i:s)
  var d=new Date("Mon, 26 Aug 2013 "+debut);
  d=d.getTime()/60000;				// Nombre de milisecondes, converti en minutes
  var f=new Date("Mon, 26 Aug 2013 "+fin);
  f=f.getTime()/60000;
  return f-d;
}

function heureFr(heure){
  heure=heure.toString();
  heure=heure.replace(/([0-9]*):([0-9]*):([0-9]*)/,"$1h$2");
  return heure;
}

function heure4(heure){
  heure=heure.toString();
  if(heure.indexOf("h")>0){
    tmp = heure.split('h');
    centiemes = parseFloat(tmp[1]) / 60;
    heure = parseFloat(tmp[0]) + parseFloat(centiemes);
    heure = heure.toFixed(2);
  }
  else if(heure.indexOf('.')>0){
    tmp = heure.split('.');
    centieme = parseFloat(heure) - parseFloat(tmp[0]);
    minutes = centieme * 0.6;
    heure = parseFloat(tmp[0]) + parseFloat(minutes);
    heure = heure.toFixed(2);
    heure = heure.toString().replace('.','h');
  }
  else{
    heure += 'h00';
  }
  return heure;
}

function removeAccents(strAccents){
  strAccents = strAccents.split('');
  strAccentsOut = new Array();
  strAccentsLen = strAccents.length;
  var accents = 'ÀÁÂÃÄÅàáâãäåÒÓÔÕÕÖØòóôõöøÈÉÊËèéêëðÇçÐÌÍÎÏìíîïÙÚÛÜùúûüÑñÿýŷỳŸỲŶ';
  var accentsOut = ['A','A','A','A','A','A','a','a','a','a','a','a','O','O','O','O','O','O','O','o','o','o','o','o','o','E','E','E','E','e','e','e','e','e','C','c','D','I','I','I','I','i','i','i','i','U','U','U','U','u','u','u','u','N','n','y','y','y','Y','Y','Y'];
  for (var y = 0; y < strAccentsLen; y++) {
    if (accents.indexOf(strAccents[y]) != -1) {
      strAccentsOut[y] = accentsOut[accents.indexOf(strAccents[y])];
    }
    else{
      strAccentsOut[y] = strAccents[y];
    }
  }
  strAccentsOut = strAccentsOut.join('');
  return strAccentsOut;
}


/**
 * Réninitialise l'URL du calendrier ICS de l'agent
 * @param int id : ID de l'agent
 * @param string nom : Prénom et Nom de l'agent (pour affichage de la confirmation
 */
function resetICSURL(id, nom)
{
  var _token = $('input[name=_token]').val();

  if(nom == undefined){
    var res = confirm("Etes vous sûr(e) de vouloir réinitialiser les URL de vos agendas ICS ?");
  } else {
    var res = confirm("Etes vous sûr(e) de vouloir réinitialiser les URL des agendas de "+nom+" ?");
  }
  
  if(res){
    $.ajax({
      url: url('agent/ics/reset-url'),
      type: "post",
      dataType: "json",
      data: {id: id, _token: _token},
      success: function(result){
        $("#urlIcs").html("<a href='"+result.url+"'>"+result.url+"</a>");
        $("#urlIcsWithAbsences").html("<a href='"+result.url+"&absences=1'>"+result.url+"&absences=1</a>");
        stackAlert('L\'URL du calendrier a été réinitialisée avec succès');
      },
      error: function(result){
        stackAlert('Une erreur est survenue lors de la réinitialisation de l\'URL \n' + ajaxErrorMessage(result), 'error');
      }
    });
  }
}

// Supprime les balises HTML
function sanitize_string(a){
  reg=new RegExp("<.[^<>]*>", "gi" );
  a=a.replace(reg,"").trim();
  return a;
}

/** pre-remplissage de l'heure de fin avec l'heure de début
* @author Farid Goara <farid.goara@u-pem.fr>
*/
function setEndHour(){
  if($("input[name=hre_debut]").val() != "" && $("input[name=hre_fin]").val() == ""){
    $('input[name=hre_fin]').val($('input[name=hre_debut]'));
  }
}

// Suppression des jours fériés
function supprime_jourFerie(id){
  if(document.getElementById("jour"+id).value){
    jour=document.getElementById("jour"+id).value;
    if(confirm("Etes vous sûr de vouloir supprimer le "+dateFr(jour)+" ?")){
      document.getElementById("tr"+id).style.display="none";
      document.getElementById("jour"+id).value="";
    }
  }
}

// updateAgentsList : actualise la liste des agents d'un select en fonction d'un paramètre deleted=yes/no
// Permet d'afficher ou non les agents supprimés dans un select (select_id) selon si une checkbox (me) est cochée ou non
// le fichier ajax.updateAgentsList.php retourne un tableau [[id=> ,nom=>, prenom=> ],[id=> ,nom=>, prenom=> ], ...] encodé en JSON
// Fonction utilisée dans les pages /absence et conges/voir.php

function updateAgentsList(me,select_id){
  var deleted=me.checked?"yes":"no";
  var index=$("#perso_id").val();
  var in_array=false;

  $.ajax({
    url: url('agent/update-list'),
    type: "get",
    dataType: "json",
    data: "deleted="+deleted,
    success: function(result){
      $("#"+select_id).html("<option value='0'>Tous</option>");
      for(key in result){
        $('#' + select_id).append('<option value="' + result[key]['id'] + '">' + result[key]['nom'] + ' ' + result[key]['prenom'] + '</option>');
        if(result[key]['id'] == index) {
          in_array=true;
        }
      }
      index=in_array?index:0;
      $("#"+select_id).val(index);
      highlight($('#' + select_id).parent('.row'));
    },
    error: function(){
      stackAlert('Une erreur est survenue lors de la mise à jour de la liste des agents.', 'error');
    }
  });
}

function updateAlert(text, translationOptions = null) {
  text = Translator.trans(text, translationOptions);
  $('#alert-text').text(text);
  $('#alert').removeClass('d-none');
}

function hideAlert() {
  $('#alert').addClass('d-none');
}

function highlight(obj) {
  obj.addClass('highlight');setTimeout(() => {obj.removeClass('highlight');}, 3000);
}

// This function checks the validity of a date (string) and ensures it complies with a specific format
function date_validation(date_value, format='DD/MM/YYYY') {
  return dayjs(date_value, format, true).isValid();
};

// This function checks the validity of a time value
function time_validation(time_value) {
  format = 'HH:mm';
  return dayjs(time_value, format, true).isValid() ;
}

// This function checks the validity of a text input
function text_validation(text_value) {
  text = sanitize_string(text_value);
  return (text !== "") ;
}

// This function checks the validity of an integer value
function int_validation(value) {
  return !isNaN(value) && parseInt(Number(value)) == value && !isNaN(parseInt(value, 10));
}

function verif_heure(heure){
  var separateur=":";
  var h=(heure.substring(0,2));
  var m=(heure.substring(3,5));
  var s=(heure.substring(6));

  var ok=0;
  if(h>-1 && h<24 && m>-1 && m<60 &&s>-1 && s<60)
    ok=1;
  return ok;
}
	
function verif_mail(mail){
  p=mail.indexOf('@');
  if (p<1 || p==(mail.length-1))
    return false;
  tmp=mail.split("@");
  p=tmp[1].indexOf('.');
  if (p<1 || p==(tmp[1].length-1))
    return false;
  return true;
}

function url(path) {
  var baseURL = $('#baseURL').val();
  if (baseURL == undefined) {
    baseURL = '';
  }

  return baseURL + path;
}
//	---------------------------		FIN Fonctions communes		------------------------	//
//	--------------------------------	Absences		---------------------------------	//
function all_day(){

  if ($('input[name="allday"]').is(':checked')) {
    $('#hre_debut').hide();
    $('#hre_fin').hide();

    $('input[name="hre_debut"]').val('');
    $('input[name="hre_fin"]').val('');

    return false;
  }

  $('#hre_debut').show();
  $('#hre_fin').show();
}
//	--------------------------------	FIN Absences		---------------------------------	//
//	--------------------------------	Aide			---------------------------------	//
function position(object,top,left){
  object.css("position","absolute");
  object.css("top",top);
  object.css("z-index",10);
  if(left=="center"){
    left=($("body").width()-object.width())/2;
    object.css("left",left);
  }
}
//	--------------------------------	FIN Aide		---------------------------------	//

//	--------------------------------	Tooltips		---------------------------------	//

function initTooltips() {
  // Select every element with a title attribute
  $('[title]').each(function() {
    // Keep an existing data-bs-toggle (modal, dropdown, collapse...): replacing it with "tooltip"
    // would disable the component (e.g. the buttons that open a modal in the planning menu)
    if (!$(this).attr('data-bs-toggle')) {
      $(this).attr('data-bs-toggle', 'tooltip');
    }
    $(this).attr('data-bs-custom-class', 'custom-tooltip');
    if (!$(this).attr('data-bs-placement')) {
      $(this).attr('data-bs-placement', 'bottom');
    }
  });

  // Initialize the tooltips on those, and on the elements with a title and another data-bs-toggle
  // (the tooltip is then created by JavaScript, the data-bs-toggle attribute keeps its component)
  const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"], [title][data-bs-toggle]:not([data-bs-toggle="tooltip"])');
  const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => bootstrap.Tooltip.getOrCreateInstance(tooltipTriggerEl));
}

// Tooltips can be closed with the Escape key (RGAA 10.13: additional content must be dismissible)
document.addEventListener('keydown', function (event) {
  if (event.key !== 'Escape' || typeof bootstrap === 'undefined') {
    return;
  }
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
    const tooltip = bootstrap.Tooltip.getInstance(element);
    if (tooltip) {
      tooltip.hide();
    }
  });
});

//	--------------------------------	END Tooltips		---------------------------------	//


// Initialisations JQuery-UI / Bootstrap
$(function(){

  $('form').on('submit', function(e){
    if (this.checkValidity() === false || $('.is-invalid').length > 0) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();

      // Enables inline-feedback
      $('.form-control:invalid').each(function() {

        if ($(this).hasClass('emoji-picker-textarea')) {
          $(this).removeAttr('required');
          $(this).next().addClass('is-invalid');
        }

        else {
          if ($(this).is(':visible')) {
            $(this).addClass('is-invalid');
          }
        }
      });
    }
    $(this).addClass('was-validated');
  });

  $('.form-control').on('change', function(e){
    $('#alert').addClass('d-none');
  })

  $('#pl-calendar').datepicker({
    format: 'yyyy-mm-dd',
    todayHighlight: true,
    language: Translator.locale,
    toggleActive : true,
  });

  $('input.datepicker').datepicker({
    format: 'dd/mm/yyyy',
    language: Translator.locale,
    enableOnReadonly : false,
    todayHighlight: true,
    autoclose: true,
    forceParse : false
  });

  $('.datepicker').attr('autocomplete', 'off');
  $('.datepicker').attr('placeholder', Translator.trans('dd/mm/yyyy'));


    // Message display when date input is invalid
    $('.datepicker:not(.start-date):not(.end-date)').on('change',function() {
       var required = typeof($(this).attr('required')) != 'undefined';
       var date = $(this).datepicker('getDate');
       var valid_date = date_validation($(this).val());

      if ((date == null && required ) || (date != null && !valid_date)) {
        $(this).addClass('is-invalid');
      }
      else {
        $(this).removeClass('is-invalid');
      }
    });

    // Message display when time input is invalid
    $('.time').on('input',function(e) {
      var required = typeof($(this).attr('required')) != 'undefined';
      var valid_time = time_validation($(this).val());

      if ((!$(this).val() && required ) || ($(this).val() && !valid_time)) {
        $(this).addClass('is-invalid');
      }
      else {
        $(this).removeClass('is-invalid');
      }
    });

    // Message display when text input is invalid
    $('input[type=text]:not(.start-date):not(.end-date)').on('keyup',function(e) {
      var required = typeof($(this).attr('required')) != 'undefined';
      var valid_text = text_validation($(this).val());
      
      if ((!valid_text && required)) {
        $(this).addClass('is-invalid');
      }
      else {
        $(this).removeClass('is-invalid');
      }
    });

    // Message display when date interval is invalid
    $('.datepicker.end-date').on('change',function() {
      var valid_start = date_validation($('.datepicker.start-date').val());
      var valid_end = date_validation($(this).val());
      var end_required = typeof($(this).attr('required')) != 'undefined';
      var start = $('.datepicker.start-date').datepicker('getDate');
      var end = $(this).datepicker('getDate');
      var feedback = $(this).parent().parent().siblings().children('.invalid-feedback');

      if((end == null && end_required ) || (end != null && !valid_end)){
        $(this).addClass('is-invalid');
        if(feedback.text() == Translator.trans("Please choose a valid date interval.") || !$('.datepicker.start-date').hasClass('is-invalid')){
          $('.datepicker.start-date').removeClass('is-invalid');
          feedback.text(Translator.trans("Please enter a valid end date"));
          feedback.show();
        }
        return;
      }

      if (!valid_end && !valid_start){
        return;
      }

      if(valid_end && !valid_start) {
        $(this).removeClass('is-invalid');
        return;
      }

      if(valid_start && valid_end && end < start) {
        $(this).addClass('is-invalid');
        $('.datepicker.start-date').addClass('is-invalid');
        feedback.text(Translator.trans("Please choose a valid date interval.", 'validators'));
        feedback.show();
        return;
      }

      $(this).removeClass('is-invalid');
      $('.datepicker.start-date').removeClass('is-invalid');
      feedback.hide()
    });

    $('.datepicker.start-date').on('change',function() {
      var valid_start = date_validation($(this).val());
      var valid_end = date_validation($('.datepicker.end-date').val());
      var end_required = typeof($('.datepicker.end-date').attr('required')) != 'undefined';
      var start = $(this).datepicker('getDate');
      var end = $('.datepicker.end-date').datepicker('getDate');
      var feedback = $(this).parent().parent().siblings().children('.invalid-feedback');

      if (end == null) {
        $('.datepicker.end-date').datepicker('destroy');
        $('.datepicker.end-date').datepicker({
          defaultViewDate : $(this).datepicker('getDate'),
          format: 'dd/mm/yyyy',
          language: Translator.locale,
          todayHighlight: true,
          autoclose: true,
          forceParse : false
        });
      }

      if(!valid_start) {
        if(valid_end) {
          $('.datepicker.end-date').removeClass('is-invalid');
        }
        $(this).addClass('is-invalid');
        feedback.text(Translator.trans("Please enter a valid start date"));
        feedback.show();
        return;
      }

      if(valid_start && ((end != null && !valid_end) || (end == null && end_required ))) {
        $(this).removeClass('is-invalid');
        feedback.text(Translator.trans("Please enter a valid end date"));
        return;
      }

      if((valid_end && valid_start && start > end)) {
        $(this).addClass('is-invalid');
        $('.datepicker.end-date').addClass('is-invalid');
        feedback.text(Translator.trans("Please choose a valid date interval.", 'validators'));
        feedback.show();
        return;
      }

      $(this).removeClass('is-invalid');
      $('.datepicker.end-date').removeClass('is-invalid');
      feedback.hide()
    });

    // One year limitation on research form
    $('.start-date.one-year').on('change', function(e) {
      var start = dayjs($('.start-date').val(), Translator.trans('DD/MM/YYYY'));
      var end = dayjs($('.end-date').val(), Translator.trans('DD/MM/YYYY'));
      var valid_start = date_validation($('.start-date').val());
      var valid_end = date_validation($('.end-date').val());
      var feedback = $(this).parent().parent().siblings().children('.invalid-feedback');

      if (valid_end && valid_start) {
        if (end.diff(start, 'year', true) > 1) {
          end = start.add(1, 'year');
          $('.end-date').val(end.format(Translator.trans('DD/MM/YYYY')));
          feedback.text(Translator.trans('Search results are limited to a period of one year'));
          feedback.show()
        }
      }
    });

    $('.end-date.one-year').on('change', function(e) {
      var start = dayjs($('.start-date').val(), Translator.trans('DD/MM/YYYY'));
      var end = dayjs($('.end-date').val(), Translator.trans('DD/MM/YYYY'));
      var valid_start = date_validation($('.start-date').val());
      var valid_end = date_validation($('.end-date').val());
      var feedback = $(this).parent().parent().siblings().children('.invalid-feedback');

      if (valid_end && valid_start) {
        if (end.diff(start, 'year', true) > 1) {
          start = end.subtract(1, 'year');
          $('.start-date').val(start.format(Translator.trans('DD/MM/YYYY')));
          feedback.text(Translator.trans('Search results are limited to a period of one year'));
          feedback.show()
        }
      }
    });

    $(document).ready(function() {

    granularity = $('form #granularity').val();
    step = setTimePickerStep(granularity);

    $('body').on('focus',".planno-timepicker", function(){
      $('.planno-timepicker').plannoTimepicker({
        interval: step,
        granularity: granularity,
        minTime: '6:00',
        minHour: 6,
        maxTime: '23:59',
        maxHour: 23,
        startTime: '6:00',
      });
    });

    $('body').on('focus',".planno-break-timepicker", function(){
      $('.planno-break-timepicker').plannoTimepicker({
        interval: 15,
        granularity: granularity,
        minTime: '00:00',
        minHour: '0',
        maxTime: '02:00',
        maxHour: '2',
        dynamic: false,
      });
    });

    $('.overtime-timepicker').plannoTimepicker({
      zindex: 9999999,
      interval: step,
      granularity: granularity,
      minTime: '00:00',
      minHour: '0',
      maxTime: '17:00',
      maxHour: '17',
      dynamic: false,
    });

    // Initializes and creates emoji set from sprite sheet
    $('.emoji-picker-textarea').each(function() {
      $(this).next('div.invalid-feedback').andSelf().wrapAll('<div class="emoji-picker-container"></div>');
      $(this).attr('data-emojiable', 'true');
      $(this).attr('data-emoji-input', 'image');
    });

    window.emojiPicker = new EmojiPicker({
        emojiable_selector: '[data-emojiable=true]',
        assetsPath: url('vendor/emoji-lib/img/'),
        popupButtonClasses: 'bi bi-emoji-smile'
    });

    window.emojiPicker.discover();

    // Remove invalid display when emoji-picker-textarea input is not empty
    // We don't add is-invalid on input because it blocks not required fields (e.g.: planning comments).
    // Adding is-invalid here is not necessary because required fields are already checked when forms are submited.
    $('div.emoji-picker-textarea').on('input', function() {
      var valid_text = text_validation($(this).text());
      var emoji = $('div.emoji-wysiwyg-editor img.img').length;

      if (valid_text || emoji) {
        $(this).removeClass('is-invalid');
      }
    });

  });

  // Tooltips
  initTooltips();

  // HolidayInfo: delete button
  document.getElementById('holiday-info-delete-btn')?.addEventListener('click', function () {
    if (confirm('Êtes vous sûr(e) de vouloir supprimer cette information ?')) {
      document.getElementById('holidayInfoDeleteForm').submit();
    }
  });

});
